<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\PageService;
use Database\Seeders\SettingSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

function registrationPayload(array $overrides = []): array
{
    return [
        'name' => 'Sari',
        'username' => 'sari',
        'email' => 'sari@example.com',
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
        'bio' => 'Guru di Banda Aceh.',
        'terms' => '1',
        ...$overrides,
    ];
}

test('the registration page renders and links to the published submission terms page', function () {
    $termsUrl = route('pages.show', 'ketentuan-kiriman-tulisan');

    $this->get(route('contributors.register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Contributor/Register')->where('termsUrl', $termsUrl));

    $this->get($termsUrl)->assertOk()->assertSee('Ketentuan Kiriman Tulisan');
});

test('a visitor can register as a contributor and receives a verification email', function () {
    Notification::fake();

    $this->post(route('contributors.store'), registrationPayload())
        ->assertRedirect(route('contributors.verification.resend-form'));

    $user = User::where('email', 'sari@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Contributor)
        ->and($user->isApproved())->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->bio)->toBe('Guru di Banda Aceh.');
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->assertGuest();
});

test('the honeypot silently drops bot registrations', function () {
    $this->post(route('contributors.store'), registrationPayload(['website' => 'spam']))
        ->assertRedirect(route('contributors.verification.resend-form'));

    expect(User::count())->toBe(0);
});

test('registration requires accepting the submission terms', function () {
    $this->post(route('contributors.store'), registrationPayload(['terms' => null]))
        ->assertSessionHasErrors('terms');
});

test('registration with a taken email or username fails validation', function () {
    User::factory()->contributor()->pendingApproval()->unverified()->create(['email' => 'ada@example.com', 'username' => 'ada']);

    $this->post(route('contributors.store'), registrationPayload(['email' => 'ada@example.com', 'username' => 'ada']))
        ->assertSessionHasErrors(['email', 'username']);
});

test('the signed link verifies without login and can be opened twice', function () {
    $user = User::factory()->contributor()->pendingApproval()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Contributor/Verified'));
    $this->get($url)->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertGuest();
});

test('a tampered or expired verification link is rejected', function () {
    $user = User::factory()->contributor()->pendingApproval()->unverified()->create();

    $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('lain@example.com')]))
        ->assertForbidden();
    $this->get(URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]))
        ->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('resend answers the same way whether or not the email exists', function () {
    Notification::fake();
    $user = User::factory()->contributor()->pendingApproval()->unverified()->create();

    $known = $this->post(route('contributors.verification.resend'), ['email' => $user->email]);
    $unknown = $this->post(route('contributors.verification.resend'), ['email' => 'tidak-ada@example.com']);

    $known->assertRedirect(route('contributors.verification.resend-form'));
    $unknown->assertRedirect(route('contributors.verification.resend-form'));
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    Notification::assertCount(1);
});

test('unverified applicants older than seven days are pruned', function () {
    $old = User::factory()->contributor()->pendingApproval()->unverified()->create(['created_at' => now()->subDays(8)]);
    $recent = User::factory()->contributor()->pendingApproval()->unverified()->create(['created_at' => now()->subDays(2)]);
    $verified = User::factory()->contributor()->pendingApproval()->create(['created_at' => now()->subDays(8)]);

    $this->artisan('contributors:prune-unverified')->assertSuccessful();

    $this->assertModelMissing($old);
    $this->assertModelExists($recent);
    $this->assertModelExists($verified);
});

test('daftar-kontributor is a reserved page slug', function () {
    expect(PageService::RESERVED_SLUGS)->toContain('daftar-kontributor');
});

test('a failed verification email still leads the applicant to the resend page', function () {
    $dispatcher = Mockery::mock(Dispatcher::class);
    $dispatcher->shouldReceive('send')->andThrow(new TransportException('SMTP tidak tersedia'));
    app()->instance(Dispatcher::class, $dispatcher);

    $this->post(route('contributors.store'), registrationPayload())
        ->assertRedirect(route('contributors.verification.resend-form'));

    expect(User::where('email', 'sari@example.com')->exists())->toBeTrue();
});
