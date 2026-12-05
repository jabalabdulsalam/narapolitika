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
    expect($settings->get('primary_color'))->toBe('#c8102e');

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('siteName', 'Portal Contoh')
        ->set('primaryColor', '#1D4ED8')
        ->set('socials.facebook', '')
        ->set('contact.editorial_email', 'meja@example.com')
        ->call('save')
        ->assertHasNoErrors();

    expect($settings->get('site_name'))->toBe('Portal Contoh')
        ->and($settings->get('primary_color'))->toBe('#1d4ed8')
        ->and($settings->get('socials.facebook'))->toBeNull()
        ->and($settings->get('contact.editorial_email'))->toBe('meja@example.com');
});

test('settings reject an invalid color, font, and social link', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('primaryColor', 'merah')
        ->set('fontFamily', 'Comic Sans')
        ->set('socials.x', 'javascript:alert(1)')
        ->call('save')
        ->assertHasErrors(['primaryColor', 'fontFamily', 'socials.x']);
});

test('settings reject keys outside the known fields', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('socials.evil', 'https://example.com')
        ->call('save')
        ->assertHasErrors('socials');

    expect(Setting::firstWhere('key', 'socials')->value)->not->toHaveKey('evil');
});
