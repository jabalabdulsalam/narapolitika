<?php

use App\Enums\ThemeOptionType;
use App\Http\Middleware\HandleInertiaRequests;
use App\Services\SettingService;
use App\Services\ThemeService;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('themes are read from their manifests with the default theme first and invalid folder names skipped', function () {
    $themes = useFixtureThemes()->all();

    expect(array_keys($themes))->toBe(['default', 'magazine'])
        ->and($themes['magazine']->name)->toBe('Magazine')
        ->and($themes['magazine']->version)->toBe('2.0.0')
        ->and($themes['magazine']->option('sidebar_position')->type)->toBe(ThemeOptionType::Select)
        ->and($themes['magazine']->option('sidebar_position')->choices)->toBe(['right' => 'Kanan', 'left' => 'Kiri']);
});

test('the active theme falls back to the default theme when the saved one no longer exists', function () {
    $themes = useFixtureThemes();
    app(SettingService::class)->put('theme', 'deleted-theme');

    expect($themes->active()->slug)->toBe('default');
});

test('theme options fall back to manifest defaults for missing or invalid saved values', function () {
    $themes = useFixtureThemes();
    app(SettingService::class)->put('theme_options', ['magazine' => [
        'primary_color' => '#000000',
        'heading_font' => 'Comic Sans',
        'sidebar_position' => 'middle',
        'show_ticker' => false,
    ]]);

    expect($themes->options($themes->find('magazine')))->toBe([
        'primary_color' => '#000000',
        'heading_font' => 'Merriweather',
        'show_ticker' => false,
        'sidebar_position' => 'right',
        'footer_note' => '',
    ]);
});

test('page and style entries fall back to the default theme files the theme does not provide', function () {
    $themes = useFixtureThemes();
    $magazine = $themes->find('magazine');

    expect($themes->pageEntry($magazine, 'Home'))->toBe('tests/Fixtures/themes/magazine/Pages/Home.tsx')
        ->and($themes->pageEntry($magazine, 'Search'))->toBe('tests/Fixtures/themes/default/Pages/Search.tsx')
        ->and($themes->styleEntry($magazine))->toBe('tests/Fixtures/themes/default/theme.css');
});

test('only color, font, and select options become CSS variables', function () {
    $themes = useFixtureThemes();

    expect($themes->cssVariables($themes->find('magazine')))->toBe([
        '--color-primary' => '#1d4ed8',
        '--font-heading' => "'Merriweather', ui-sans-serif, system-ui, sans-serif",
    ]);
});

test('public pages share the active theme and print its CSS variables and fonts', function () {
    $themes = app(ThemeService::class);
    $themes->saveOptions($themes->find('default'), [...$themes->options($themes->find('default')), 'primary_color' => '#1D4ED8', 'font_family' => 'Lato', 'show_ticker' => false]);

    $this->get(route('home'))
        ->assertSee('--color-primary: #1d4ed8;', false)
        ->assertSee("--font-sans: 'Lato', ui-sans-serif", false)
        ->assertSee('family=lato:400,500,600,700', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.slug', 'default')
            ->where('theme.options.show_ticker', false)
            ->where('theme.options.primary_color', '#1d4ed8'));
});

test('switching themes changes the Inertia asset version so open tabs reload', function () {
    $themes = useFixtureThemes();
    $this->withoutVite();
    $version = app(HandleInertiaRequests::class)->version(request());

    $themes->activate($themes->find('magazine'));

    $this->get(route('home'), ['X-Inertia' => 'true', 'X-Inertia-Version' => $version])->assertStatus(409);
});
