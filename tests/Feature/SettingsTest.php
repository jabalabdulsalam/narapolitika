<?php

use App\Livewire\Dashboard\Settings\Index;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\SettingSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

test('admins can update settings and the cached values refresh', function () {
    $settings = app(SettingService::class);

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('siteName', 'Portal Contoh')
        ->set('socials.facebook', '')
        ->set('contact.editorial_email', 'meja@example.com')
        ->call('save')
        ->assertHasNoErrors();

    expect($settings->get('site_name'))->toBe('Portal Contoh')
        ->and($settings->get('socials.facebook'))->toBeNull()
        ->and($settings->get('contact.editorial_email'))->toBe('meja@example.com');
});

test('settings reject a non-http social link', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('socials.x', 'javascript:alert(1)')
        ->call('save')
        ->assertHasErrors(['socials.x']);
});

test('settings reject keys outside the known fields', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('socials.evil', 'https://example.com')
        ->call('save')
        ->assertHasErrors('socials');

    expect(Setting::firstWhere('key', 'socials')->value)->not->toHaveKey('evil');
});
