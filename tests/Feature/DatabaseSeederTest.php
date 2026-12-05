<?php

use App\Enums\ArticleStatus;
use App\Enums\MenuLocation;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Category;
use App\Models\EditorialGroup;
use App\Models\HomepageSection;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;

beforeEach(function () {
    $this->seed();
});

test('seeder creates an admin, active authors, and an inactive author', function () {
    expect(User::where('username', 'admin')->first()->role)->toBe(UserRole::Admin)
        ->and(User::where('role', UserRole::Author)->where('is_active', true)->count())->toBeGreaterThanOrEqual(2)
        ->and(User::where('is_active', false)->exists())->toBeTrue();
});

test('seeder creates articles in every status with at most five headlines', function () {
    foreach (ArticleStatus::cases() as $status) {
        expect(Article::where('status', $status)->exists())->toBeTrue("Missing {$status->value} article");
    }

    expect(Article::where('is_headline', true)->count())->toBe(5)
        ->and(Article::where('is_headline', true)->where('status', '!=', ArticleStatus::Published)->exists())->toBeFalse();
});

test('seeded published articles are publicly visible and scheduled ones are not', function () {
    expect(Article::published()->count())->toBe(Article::where('status', ArticleStatus::Published)->count())
        ->and(Article::published()->where('status', ArticleStatus::Scheduled)->exists())->toBeFalse();
});

test('seeder creates every static page from the PRD with the right templates', function () {
    $slugs = ['tentang-kami', 'redaksi', 'kode-etik', 'pedoman-media-siber', 'karir', 'info-iklan', 'pasang-iklan', 'media-partner', 'kontak'];

    expect(Page::pluck('slug')->all())->toEqualCanonicalizing($slugs)
        ->and(Page::firstWhere('slug', 'redaksi')->template)->toBe(PageTemplate::Redaksi)
        ->and(Page::firstWhere('slug', 'kontak')->template)->toBe(PageTemplate::Contact);
});

test('seeder creates sub categories, menus in every location, sections, editorial groups, and settings', function () {
    expect(Category::firstWhere('slug', 'novel')->parent->slug)->toBe('budaya')
        ->and(HomepageSection::count())->toBeGreaterThan(0)
        ->and(EditorialGroup::pluck('name')->all())->toContain('Redaksi', 'Bisnis & Administrasi', 'Tim TV')
        ->and(Setting::firstWhere('key', 'site_name')->value)->toBe(config('app.name'));

    foreach (MenuLocation::cases() as $location) {
        expect(Menu::where('location', $location)->exists())->toBeTrue("Missing {$location->value} menu");
    }
});
