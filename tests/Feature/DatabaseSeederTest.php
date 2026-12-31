<?php

use App\Enums\ArticleStatus;
use App\Enums\MenuLocation;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Jobs\GenerateMediaVariants;
use App\Models\Article;
use App\Models\Category;
use App\Models\EditorialGroup;
use App\Models\HomepageSection;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ArticleSeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    fakeSeededMedia();
    $this->seed();
});

test('seeder creates an admin, active authors, and an inactive author', function () {
    expect(User::where('username', 'admin')->first()->role)->toBe(UserRole::Admin)
        ->and(User::where('role', UserRole::Reporter)->where('is_active', true)->count())->toBeGreaterThanOrEqual(2)
        ->and(User::where('is_active', false)->exists())->toBeTrue();
});

test('seeder imports every titled WordPress post with its author, category, tags, views, and date', function () {
    $article = Article::firstWhere('slug', 'bersih-bersih-60-warga-tanjung-priok-ikuti-program-padat-karya');

    expect(Article::where('status', ArticleStatus::Published)->count())->toBe(177)
        ->and($article->author->username)->toBe('narapolitika')
        ->and($article->category->slug)->toBe('berita')
        ->and($article->tags->pluck('slug')->all())->toEqualCanonicalizing(['dki-jakarta', 'tag-berita'])
        ->and($article->views_count)->toBe(122)
        ->and($article->published_at->toDateTimeString())->toBe('2019-03-16 08:10:58')
        ->and($article->content)->toStartWith('<p>Jakarta - Kementerian Perhubungan')
        ->and($article->featured_media_id)->toBeNull();
});

test('seeder copies featured images from the bundled uploads into the public disk and queues their WebP variants', function () {
    $media = Article::firstWhere('slug', 'demi-xpander-mitsubishi-bakal-mengimpor-kembali-pajero-sport')->featuredMedia;
    $source = database_path('seeders/data/uploads/2019/03/pajero-sport-dakar-min.jpg');

    expect($media->path)->toBe('media/wp/2019/03/pajero-sport-dakar-min.jpg')
        ->and($media->width)->toBe(getimagesize($source)[0])
        ->and(Storage::disk('public')->get($media->path))->toBe(file_get_contents($source));

    Queue::assertPushed(GenerateMediaVariants::class, fn (GenerateMediaVariants $job) => $job->media->is($media));
});

test('seeder makes the newest illustrated articles the five headlines', function () {
    expect(Article::where('is_headline', true)->count())->toBe(5)
        ->and(Article::where('is_headline', true)->whereNull('featured_media_id')->exists())->toBeFalse()
        ->and(Article::where('is_headline', true)->min('published_at'))
        ->toBeGreaterThanOrEqual(Article::where('is_headline', false)->whereNotNull('featured_media_id')->max('published_at'));
});

test('re-running the article seeder imports only posts that are not in the database yet and keeps the headlines', function () {
    $oldest = Article::whereNotNull('published_at')->oldest('published_at')->first();
    $oldest->forceDelete();
    $headlineIds = Article::where('is_headline', true)->pluck('id')->all();
    $total = Article::count();

    $this->seed([TagSeeder::class, ArticleSeeder::class]);

    expect(Article::count())->toBe($total + 1)
        ->and(Article::where('slug', $oldest->slug)->exists())->toBeTrue()
        ->and(Article::where('is_headline', true)->pluck('id')->all())->toEqualCanonicalizing($headlineIds);
});

test('seeder files posts with only the fallback category under it and others under their specific category', function () {
    $multiCategory = Article::has('categories')->with('categories')->first();

    expect($multiCategory->category->slug)->not->toBe('berita')
        ->and($multiCategory->categories->pluck('id'))->not->toContain($multiCategory->category_id)
        ->and(Category::where('slug', 'uncategorized')->exists())->toBeFalse();
});

test('seeded published articles are publicly visible and scheduled ones are not', function () {
    expect(Article::published()->count())->toBe(Article::where('status', ArticleStatus::Published)->count())
        ->and(Article::published()->where('status', ArticleStatus::Scheduled)->exists())->toBeFalse();
});

test('seeder creates every static page from the PRD with the right templates', function () {
    $slugs = ['tentang-kami', 'redaksi', 'kode-etik', 'pedoman-media-siber', 'karir', 'info-iklan', 'pasang-iklan', 'media-partner', 'kontak', 'ketentuan-kiriman-tulisan'];

    expect(Page::pluck('slug')->all())->toEqualCanonicalizing($slugs)
        ->and(Page::firstWhere('slug', 'redaksi')->template)->toBe(PageTemplate::Redaksi)
        ->and(Page::firstWhere('slug', 'kontak')->template)->toBe(PageTemplate::Contact);
});

test('seeder creates menus in every location, sections, editorial groups, and settings', function () {
    expect(HomepageSection::count())->toBeGreaterThan(0)
        ->and(EditorialGroup::pluck('name')->all())->toContain('Redaksi', 'Bisnis & Administrasi', 'Tim TV')
        ->and(Setting::firstWhere('key', 'site_name')->value)->toBe(config('app.name'));

    foreach (MenuLocation::cases() as $location) {
        expect(Menu::where('location', $location)->exists())->toBeTrue("Missing {$location->value} menu");
    }
});

test('article seeder only downloads images from the narapolitika.net uploads folder', function () {
    $seeder = app(ArticleSeeder::class);
    $download = fn (string $url) => (new ReflectionMethod($seeder, 'downloadUpload'))->invoke($seeder, $url, sys_get_temp_dir().'/never-written.jpg');
    $copy = fn (string $url) => (new ReflectionMethod($seeder, 'copyUpload'))->invoke($seeder, $url);

    expect($download('https://evil.test/x?u=https://narapolitika.net/wp-content/uploads/a.jpg'))->toBeFalse()
        ->and($copy('https://narapolitika.net/wp-content/uploads/../../.env.jpg'))->toBeNull()
        ->and($copy('https://narapolitika.net/wp-content/uploads/2026/12/shell.php'))->toBeNull();
});
