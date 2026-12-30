<?php

use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
    Setting::updateOrCreate(['key' => 'site_name'], ['value' => 'Kabar Nusantara']);
});

test('an article page renders title, meta, Open Graph, and NewsArticle JSON-LD in the server HTML', function () {
    $category = Category::factory()->create(['name' => 'Daerah', 'slug' => 'daerah', 'parent_id' => null]);
    $author = User::factory()->reporter()->create(['name' => 'Rina', 'username' => 'rina', 'email' => 'rina@example.com']);
    Article::factory()->published()->for($author, 'author')->for($category)->create([
        'title' => 'Banjir Melanda Kota',
        'slug' => 'banjir-melanda-kota',
        'meta_title' => null,
        'meta_description' => 'Ringkasan </script><script>alert(1)</script> banjir',
        'published_at' => '2026-12-04 15:05:00',
    ]);

    $response = $this->get(route('articles.show', 'banjir-melanda-kota'));

    $response->assertOk()
        ->assertSee('<title>Banjir Melanda Kota - Kabar Nusantara</title>', false)
        ->assertSee('<link data-inertia="canonical" rel="canonical" href="'.route('articles.show', 'banjir-melanda-kota').'">', false)
        ->assertSee('<meta data-inertia="og:type" property="og:type" content="article">', false)
        ->assertSee('"@type":"NewsArticle"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('"url":"'.route('authors.show', 'rina').'"', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('rina@example.com')
        ->assertInertia(fn (Assert $page) => $page
            ->where('seo.title', 'Banjir Melanda Kota - Kabar Nusantara')
            ->where('seo.type', 'article')
            ->where('seo.publishedTime', '2026-12-04T15:05:00+07:00'));
});

test('the article meta title and description override the defaults', function () {
    Article::factory()->published()->create([
        'slug' => 'judul-panjang',
        'meta_title' => 'Judul SEO',
        'meta_description' => 'Deskripsi SEO',
    ]);

    $this->get(route('articles.show', 'judul-panjang'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seo.title', 'Judul SEO - Kabar Nusantara')
            ->where('seo.description', 'Deskripsi SEO'));
});

test('the article JSON-LD carries language, keywords, word count, and the newsroom policy pages', function () {
    Page::factory()->create(['slug' => 'kode-etik', 'template' => PageTemplate::Default, 'is_published' => true]);
    Page::factory()->create(['slug' => 'pedoman-media-siber', 'template' => PageTemplate::Default, 'is_published' => false]);
    $article = Article::factory()->published()->create(['slug' => 'berita-pemilu', 'content' => '<p>Satu dua <strong>tiga</strong> empat</p>']);
    $article->tags()->attach([
        Tag::factory()->create(['name' => 'Pemilu'])->id,
        Tag::factory()->create(['name' => 'KPU'])->id,
    ]);

    $this->get(route('articles.show', 'berita-pemilu'))
        ->assertOk()
        ->assertSee('"inLanguage":"id-ID"', false)
        ->assertSee('"wordCount":4', false)
        ->assertSee('"isAccessibleForFree":true', false)
        ->assertSee('Pemilu', false)
        ->assertSee('"ethicsPolicy":"'.route('pages.show', 'kode-etik').'"', false)
        ->assertDontSee('publishingPrinciples', false);
});

test('the home page describes the organization and the site search', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('"@type":"Organization"', false)
        ->assertSee('"@type":"SearchAction"', false)
        ->assertInertia(fn (Assert $page) => $page->where('seo.canonical', route('home')));
});

test('an author page describes the author as a Person', function () {
    $author = User::factory()->reporter()->create(['name' => 'Rina', 'username' => 'rina', 'position' => 'Reporter']);
    Article::factory()->published()->for($author, 'author')->create();

    $this->get(route('authors.show', 'rina'))
        ->assertOk()
        ->assertSee('"@type":"Person"', false)
        ->assertSee('"jobTitle":"Reporter"', false);
});

test('paginated listings use the page number in the title and canonical URL', function () {
    $category = Category::factory()->create(['name' => 'Olahraga', 'slug' => 'olahraga']);
    Article::factory()->published()->for($category)->count(21)->create();

    $this->get(route('categories.show', ['slug' => 'olahraga', 'page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('seo.title', 'Olahraga - Halaman 2 - Kabar Nusantara')
            ->where('seo.canonical', route('categories.show', 'olahraga').'?page=2'));
});

test('search results and error pages are not indexed', function () {
    $this->get(route('search', ['q' => 'banjir']))
        ->assertOk()
        ->assertSee('<meta data-inertia="robots" name="robots" content="noindex, follow">', false);

    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('<meta data-inertia="robots" name="robots" content="noindex">', false);
});

test('public responses carry security headers', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('pages without their own image share the branded default Open Graph image as a large card', function () {
    Article::factory()->published()->create(['slug' => 'tanpa-foto', 'featured_media_id' => null]);
    $default = asset('images/og-default.png');

    $this->get(route('home'))
        ->assertSee('<meta data-inertia="og:image" property="og:image" content="'.$default.'">', false)
        ->assertSee('<meta data-inertia="twitter:card" name="twitter:card" content="summary_large_image">', false);

    $this->get(route('articles.show', 'tanpa-foto'))
        ->assertInertia(fn (Assert $page) => $page->where('seo.image', $default));

    expect(public_path('images/og-default.png'))->toBeFile();
});

test('public pages fall back to the bundled favicon and always offer an Apple touch icon', function () {
    Setting::where('key', 'favicon_media_id')->delete();

    $this->get(route('home'))
        ->assertSee('<link rel="icon" href="'.asset('favicon.ico').'" sizes="any">', false)
        ->assertSee('<link rel="apple-touch-icon" href="'.asset('images/apple-touch-icon.png').'">', false);

    expect(filesize(public_path('favicon.ico')))->toBeGreaterThan(0);
});
