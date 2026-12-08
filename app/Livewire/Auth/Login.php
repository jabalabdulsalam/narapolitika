<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Masuk')]
class Login extends Component
{
    private const MAX_ATTEMPTS = 5;

    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Set after a correct password on an unverified account, to offer a new verification link.
     */
    public bool $unverified = false;

    public function login(): void
    {
        $this->validate();
        $this->ensureIsNotRateLimited();

        $denial = null;
        $this->unverified = false;

        $authenticated = Auth::attemptWhen(
            ['email' => $this->email, 'password' => $this->password],
            function (User $user) use (&$denial): bool {
                $denial = $user->dashboardAccessDenial();
                $this->unverified = $denial !== null && $user->is_active && ! $user->hasVerifiedEmail();

                return $denial === null;
            },
            $this->remember,
        );

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => $denial ?? __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        $this->redirectIntended(route('dashboard.index'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth.login');
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout(request()));

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
