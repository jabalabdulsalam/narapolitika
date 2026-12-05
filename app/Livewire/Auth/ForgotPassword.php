<?php

namespace App\Livewire\Auth;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.auth')]
#[Title('Lupa Kata Sandi')]
class ForgotPassword extends Component
{
    #[Validate('required|string|email')]
    public string $email = '';

    public ?string $status = null;

    public function sendResetLink(): void
    {
        $this->validate();

        $key = 'forgot-password|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        RateLimiter::hit($key);

        Password::sendResetLink(['email' => $this->email]);

        // Same message whether or not the email exists, to avoid account enumeration.
        $this->status = __('passwords.sent');
        $this->reset('email');
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password');
    }
}
