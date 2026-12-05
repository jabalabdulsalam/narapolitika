<?php

use App\Models\Article;
use App\Models\Menu;
use App\Models\User;
use App\Services\ArticleWorkflowService;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);

    // Serialize like the production stores do, so cached DTOs must survive unserialization.
    config(['cache.stores.array.serialize' => true]);
    Cache::purge('array');
});

test('the home page is served from cache until content changes', function () {
    $article = Article::factory()->published()->create(['title' => 'Judul Lama']);
    $this->get(route('home'))->assertOk();

    // A query-builder update fires no model events, so the cached page stays as it was.
    Article::query()->whereKey($article->id)->update(['title' => 'Judul Diam-diam']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('home.headlines.0.title', 'Judul Lama'));
});

test('publishing an article clears the cached home page', function () {
    Article::factory()->published()->create(['published_at' => now()->subDay()]);
    $pending = Article::factory()->pending()->create(['title' => 'Berita Baru Terbit']);
    $this->get(route('home'))->assertOk();

    app(ArticleWorkflowService::class)->publish($pending, User::factory()->admin()->create());

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('home.headlines.0.title', 'Berita Baru Terbit'));
});

test('changing a menu clears the cached navigation', function () {
    $this->get(route('home'))->assertOk();

    Menu::factory()->create(['location' => 'main', 'label' => 'Ekonomi', 'url' => '/category/ekonomi', 'parent_id' => null]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('layout.menus.main.0.label', 'Ekonomi'));
});

test('counting a view does not clear the cache', function () {
    $article = Article::factory()->published()->create(['title' => 'Judul Lama', 'slug' => 'judul-lama']);
    $this->get(route('home'))->assertOk();
    Article::query()->whereKey($article->id)->update(['title' => 'Judul Diam-diam']);

    $this->withHeader('User-Agent', 'Mozilla/5.0')->get(route('articles.show', 'judul-lama'))->assertOk();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('home.headlines.0.title', 'Judul Lama'));
});
