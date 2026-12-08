<?php

use App\Livewire\Dashboard\Appearance\Index;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\SettingSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

test('admins can activate another theme and get its options to edit', function () {
    useFixtureThemes();

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->assertSee(['Default', 'Magazine'])
        ->call('activate', 'magazine')
        ->assertHasNoErrors()
        ->assertSet('options.primary_color', '#1d4ed8')
        ->assertSet('options.sidebar_position', 'right');

    expect(app(SettingService::class)->get('theme'))->toBe('magazine');
});

test('activating an unknown theme is rejected and keeps the current theme', function () {
    useFixtureThemes();

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('activate', '../etc')
        ->assertHasErrors('theme');

    expect(app(SettingService::class)->get('theme'))->toBe('default');
});

test('admins can save the active theme options', function () {
    useFixtureThemes()->activate(useFixtureThemes()->find('magazine'));

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('options.primary_color', '#22C55E')
        ->set('options.show_ticker', false)
        ->set('options.sidebar_position', 'left')
        ->call('save')
        ->assertHasNoErrors();

    expect(app(SettingService::class)->get('theme_options.magazine'))->toMatchArray([
        'primary_color' => '#22c55e',
        'show_ticker' => false,
        'sidebar_position' => 'left',
        'heading_font' => 'Merriweather',
    ]);
});

test('theme options reject values outside each option type', function () {
    useFixtureThemes()->activate(useFixtureThemes()->find('magazine'));

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('options.primary_color', 'merah')
        ->set('options.heading_font', 'Comic Sans')
        ->set('options.sidebar_position', 'middle')
        ->call('save')
        ->assertHasErrors(['options.primary_color', 'options.heading_font', 'options.sidebar_position']);

    expect(app(SettingService::class)->get('theme_options.magazine'))->toBeNull();
});

test('authors cannot activate themes or save options', function () {
    useFixtureThemes();
    $author = User::factory()->reporter()->create();

    Livewire::actingAs($author)->test(Index::class)->assertForbidden();
});
