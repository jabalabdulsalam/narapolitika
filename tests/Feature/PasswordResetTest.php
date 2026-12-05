<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

test('a reset link is sent to a registered email', function () {
    Notification::fake();
    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSet('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('an unknown email gets the same response without a notification', function () {
    Notification::fake();

    Livewire::test(ForgotPassword::class)
        ->set('email', 'tidak-ada@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSet('status', __('passwords.sent'));

    Notification::assertNothingSent();
});

test('the reset password page renders for a token', function () {
    $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@example.com']))
        ->assertOk()
        ->assertSeeLivewire(ResetPassword::class);
});

test('a password can be reset with a valid token', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', $user->email)
        ->set('password', 'kata-sandi-baru')
        ->set('password_confirmation', 'kata-sandi-baru')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('kata-sandi-baru', $user->fresh()->password))->toBeTrue();
});

test('a password cannot be reset with an invalid token', function () {
    $user = User::factory()->create();

    Livewire::test(ResetPassword::class, ['token' => 'token-palsu'])
        ->set('email', $user->email)
        ->set('password', 'kata-sandi-baru')
        ->set('password_confirmation', 'kata-sandi-baru')
        ->call('resetPassword')
        ->assertHasErrors('email');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
