<?php

use App\DTOs\UserData;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard\Users\Index as UsersIndex;
use App\Models\User;
use App\Notifications\ContributorApplicationRejected;
use App\Notifications\ContributorApproved;
use App\Services\UserService;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;

test('login is refused with a specific message until the account is approved', function (string $state, string $message) {
    $user = User::factory()->contributor()->{$state}()->create(['password' => 'password']);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors(['email' => $message]);

    $this->assertGuest();
})->with([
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

test('admins approve applicants and the applicant is emailed', function () {
    Notification::fake();
    $applicant = User::factory()->contributor()->pendingApproval()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsersIndex::class)
        ->call('approve', $applicant->id);

    expect($applicant->fresh()->isApproved())->toBeTrue();
    Notification::assertSentTo($applicant, ContributorApproved::class, function (ContributorApproved $notification) use ($applicant) {
        $mail = implode("\n", $notification->toMail($applicant)->introLines);

        return str_contains($mail, $applicant->email) && str_contains($mail, $applicant->username);
    });
});

test('approval queues the email instead of sending it during the request', function () {
    Queue::fake();
    $applicant = User::factory()->contributor()->pendingApproval()->create();

    app(UserService::class)->approve($applicant);

    expect($applicant->fresh()->isApproved())->toBeTrue();
    Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notification instanceof ContributorApproved);
});

test('approving and rejecting still work when the email cannot be sent', function () {
    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('send')->andThrow(new TransportException('SMTP belum diatur'));
    app()->instance(Dispatcher::class, $dispatcher);
    $approved = User::factory()->contributor()->pendingApproval()->unverified()->create();
    $rejected = User::factory()->contributor()->pendingApproval()->unverified()->create();

    app(UserService::class)->approve($approved);
    app(UserService::class)->rejectApplication($rejected);

    expect($approved->fresh()->isApproved())->toBeTrue();
    $this->assertModelMissing($rejected);
});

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

test('the pending filter lists every applicant awaiting approval, including ones who signed up before email verification was dropped', function () {
    User::factory()->contributor()->pendingApproval()->create(['name' => 'Calon Menunggu']);
    User::factory()->contributor()->pendingApproval()->unverified()->create(['name' => 'Calon Lama']);
    User::factory()->contributor()->create(['name' => 'Kontributor Aktif']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(UsersIndex::class)
        ->set('status', 'pending')
        ->assertSee('Calon Menunggu')
        ->assertSee('Calon Lama')
        ->assertDontSee('Kontributor Aktif');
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
