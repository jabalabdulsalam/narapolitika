<?php

use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use Database\Seeders\SettingSeeder;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('the sitemap lists published content and never unpublished articles', function () {
    Article::factory()->published()->create(['slug' => 'berita-terbit']);
    Article::factory()->draft()->create(['slug' => 'berita-draft']);
    Article::factory()->pending()->create(['slug' => 'berita-pending']);
    Article::factory()->scheduled()->create(['slug' => 'berita-terjadwal']);
    Category::factory()->create(['slug' => 'olahraga', 'is_active' => true]);
    Category::factory()->create(['slug' => 'nonaktif', 'is_active' => false]);
    Page::factory()->create(['slug' => 'tentang-kami', 'template' => PageTemplate::Default, 'is_published' => true]);
    Page::factory()->create(['slug' => 'draf-halaman', 'template' => PageTemplate::Default, 'is_published' => false]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('articles.show', 'berita-terbit').'</loc>', false)
        ->assertSee('<loc>'.route('categories.show', 'olahraga').'</loc>', false)
        ->assertSee('<loc>'.route('pages.show', 'tentang-kami').'</loc>', false)
        ->assertDontSee('berita-draft')
        ->assertDontSee('berita-pending')
        ->assertDontSee('berita-terjadwal')
        ->assertDontSee('nonaktif')
        ->assertDontSee('draf-halaman');
});

test('the news sitemap only lists articles published in the last two days', function () {
    $this->travelTo('2026-12-05 12:00:00');
    Article::factory()->published()->create(['slug' => 'berita-kemarin', 'published_at' => '2026-12-04 12:00:00']);
    Article::factory()->published()->create(['slug' => 'berita-lama', 'published_at' => '2026-12-01 12:00:00']);
    Article::factory()->scheduled()->create(['slug' => 'berita-terjadwal', 'published_at' => '2026-12-05 18:00:00']);

    $this->get('/news-sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>'.route('articles.show', 'berita-kemarin').'</loc>', false)
        ->assertSee('<news:publication_date>2026-12-04T12:00:00+07:00</news:publication_date>', false)
        ->assertDontSee('berita-lama')
        ->assertDontSee('berita-terjadwal');
});

test('the RSS feed lists published articles only', function () {
    Article::factory()->published()->create(['title' => 'Berita Terbit', 'slug' => 'berita-terbit']);
    Article::factory()->draft()->create(['title' => 'Berita Draft']);
    Article::factory()->scheduled()->create(['title' => 'Berita Terjadwal']);

    $this->get('/feed')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertSee('<title>Berita Terbit</title>', false)
        ->assertSee('<link>'.route('articles.show', 'berita-terbit').'</link>', false)
        ->assertDontSee('Berita Draft')
        ->assertDontSee('Berita Terjadwal');
});

test('llms.txt summarizes channels, pages, and published articles only', function () {
    Category::factory()->create(['name' => 'Olahraga', 'slug' => 'olahraga', 'parent_id' => null, 'is_active' => true]);
    Page::factory()->create(['title' => 'Kode Etik', 'slug' => 'kode-etik', 'template' => PageTemplate::Default, 'is_published' => true]);
    Article::factory()->published()->create(['title' => 'Berita [Terbit]', 'slug' => 'berita-terbit']);
    Article::factory()->draft()->create(['title' => 'Berita Draft']);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertSee('- [Olahraga]('.route('categories.show', 'olahraga').')', false)
        ->assertSee('- [Kode Etik]('.route('pages.show', 'kode-etik').')', false)
        ->assertSee('- [Berita (Terbit)]('.route('articles.show', 'berita-terbit').')', false)
        ->assertDontSee('Berita Draft');
});

test('robots.txt blocks private areas and points to both sitemaps', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /dashboard')
        ->assertSee('Disallow: /search')
        ->assertSee('Sitemap: '.route('sitemap'))
        ->assertSee('Sitemap: '.route('news-sitemap'));
});
