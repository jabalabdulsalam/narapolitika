<?php

use App\DTOs\UserData;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard\Users\Index as UsersIndex;
use App\Models\User;
use App\Notifications\ContributorApplicationRejected;
use App\Notifications\ContributorApproved;
use App\Services\UserService;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('login is refused with a specific message until the account is verified and approved', function (string $state, string $message) {
    $user = User::factory()->contributor()->{$state}()->create(['password' => 'password']);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors(['email' => $message]);

    $this->assertGuest();
})->with([
    'unverified' => ['unverified', 'Email Anda belum diverifikasi. Cek kotak masuk Anda atau kirim ulang tautan verifikasi.'],
    'awaiting approval' => ['pendingApproval', 'Akun Anda sedang menunggu persetujuan admin.'],
]);

test('an approved contributor can log in', function () {
    $user = User::factory()->contributor()->create(['password' => 'password']);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

test('an open session is ended when the account is no longer approved', function () {
    $user = User::factory()->contributor()->create();
    $user->forceFill(['approved_at' => null])->save();

    $this->actingAs($user)->get(route('dashboard.index'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('admins approve verified applicants and the applicant is emailed', function () {
    Notification::fake();
    $applicant = User::factory()->contributor()->pendingApproval()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsersIndex::class)
        ->call('approve', $applicant->id);

    expect($applicant->fresh()->isApproved())->toBeTrue();
    Notification::assertSentTo($applicant, ContributorApproved::class);
});

test('unverified applicants cannot be approved', function () {
    app(UserService::class)->approve(User::factory()->contributor()->pendingApproval()->unverified()->create());
})->throws(DomainException::class, 'Email pendaftar belum diverifikasi.');

test('rejecting an application deletes the account and emails the applicant', function () {
    Notification::fake();
    $applicant = User::factory()->contributor()->pendingApproval()->create(['email' => 'calon@example.com']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsersIndex::class)
        ->call('rejectApplication', $applicant->id);

    $this->assertModelMissing($applicant);
    Notification::assertSentOnDemand(
        ContributorApplicationRejected::class,
        fn ($notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'calon@example.com',
    );
});

test('an approved account cannot be rejected as an application', function () {
    app(UserService::class)->rejectApplication(User::factory()->contributor()->create());
})->throws(DomainException::class);

test('editors cannot open the user page to approve applicants', function () {
    Livewire::actingAs(User::factory()->editor()->create())
        ->test(UsersIndex::class)
        ->assertForbidden();
});

test('the pending filter lists only verified applicants awaiting approval', function () {
    User::factory()->contributor()->pendingApproval()->create(['name' => 'Calon Menunggu']);
    User::factory()->contributor()->pendingApproval()->unverified()->create(['name' => 'Calon Belum Verifikasi']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsersIndex::class)
        ->set('status', 'pending')
        ->assertSee('Calon Menunggu')
        ->assertDontSee('Calon Belum Verifikasi');
});

test('the unverified filter lists only applicants who have not verified their email', function () {
    User::factory()->contributor()->pendingApproval()->create(['name' => 'Calon Menunggu']);
    User::factory()->contributor()->pendingApproval()->unverified()->create(['name' => 'Calon Belum Verifikasi']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsersIndex::class)
        ->set('status', 'unverified')
        ->assertSee('Calon Belum Verifikasi')
        ->assertDontSee('Calon Menunggu');
});

test('accounts created by an admin are verified and approved immediately', function () {
    $user = app(UserService::class)->create(UserData::fromArray([
        'name' => 'Baru',
        'username' => 'baru',
        'email' => 'baru@example.com',
        'role' => 'reporter',
        'password' => 'Rahasia123!',
    ]));

    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->isApproved())->toBeTrue();
});

test('approving an already approved account sends nothing', function () {
    Notification::fake();
    $user = User::factory()->reporter()->create(['approved_at' => now()->subYear()]);

    expect(fn () => app(UserService::class)->approve($user))->toThrow(DomainException::class);
    Notification::assertNothingSent();
});
