<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ContributorApplicationReceived;
use App\Services\PageService;
use Database\Seeders\SettingSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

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

test('a visitor can register as a contributor, waits for approval, and the editors are emailed', function () {
    Notification::fake();

    $this->post(route('contributors.store'), registrationPayload())
        ->assertRedirect(route('contributors.registered'));

    $user = User::where('email', 'sari@example.com')->firstOrFail();

    expect($user->role)->toBe(UserRole::Contributor)
        ->and($user->isApproved())->toBeFalse()
        ->and(User::awaitingApproval()->pluck('id')->all())->toBe([$user->id])
        ->and($user->bio)->toBe('Guru di Banda Aceh.');
    Notification::assertSentOnDemandTimes(ContributorApplicationReceived::class, 1);
    Notification::assertSentOnDemand(
        ContributorApplicationReceived::class,
        fn (ContributorApplicationReceived $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'narapolitikadotnet@gmail.com'
            && $notification->applicant->is($user),
    );
    $this->assertGuest();

    $this->get(route('contributors.registered'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Contributor/Registered'));
});

test('the honeypot silently drops bot registrations', function () {
    $this->post(route('contributors.store'), registrationPayload(['website' => 'spam']))
        ->assertRedirect(route('contributors.registered'));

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

test('daftar-kontributor is a reserved page slug', function () {
    expect(PageService::RESERVED_SLUGS)->toContain('daftar-kontributor');
});
