<?php

use App\Enums\SectionLayout;
use App\Models\Ad;
use App\Models\Article;
use App\Models\ArticleView;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Menu;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('the slider shows headlines in admin order', function () {
    $second = Article::factory()->headline(2)->create();
    $first = Article::factory()->headline(1)->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->where('home.headlines.0.id', $first->id)
        ->where('home.headlines.1.id', $second->id));
});

test('the slider falls back to the latest articles when no headline is chosen', function () {
    $older = Article::factory()->published()->create(['published_at' => now()->subDay()]);
    $newer = Article::factory()->published()->create(['published_at' => now()->subHour()]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('home.headlines.0.id', $newer->id)
        ->where('home.headlines.1.id', $older->id));
});

test('Berita Terkini never repeats a slider article', function () {
    $headline = Article::factory()->headline()->create(['published_at' => now()]);
    Article::factory()->published()->count(3)->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('home.latestNews', 3)
        ->where('home.latestNews', fn ($articles) => collect($articles)->pluck('id')->doesntContain($headline->id)));
});

test('only published articles whose time has come appear on the home page', function (string $state) {
    $hidden = Article::factory()->{$state}()->create(['title' => 'Tidak Boleh Tampil']);
    Article::factory()->published()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Tidak Boleh Tampil');
})->with(['draft', 'pending', 'scheduled', 'rejected', 'archived']);

test('a published article scheduled in the future stays hidden', function () {
    Article::factory()->published()->create(['title' => 'Belum Waktunya', 'published_at' => now()->addHour()]);

    $this->get(route('home'))->assertDontSee('Belum Waktunya');
});

test('trending ranks by views in the last 7 days', function () {
    $popularLongAgo = Article::factory()->published()->create(['views_count' => 9000]);
    $popularThisWeek = Article::factory()->published()->create(['views_count' => 10]);
    ArticleView::factory()->for($popularThisWeek)->create(['date' => today()->subDays(2), 'count' => 50]);
    ArticleView::factory()->for($popularLongAgo)->create(['date' => today()->subDays(20), 'count' => 9000]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('home.trending.0.id', $popularThisWeek->id)
        ->where('home.trending.1.id', $popularLongAgo->id));
});

test('a category section includes articles from its sub-categories and additional categories', function () {
    $parent = Category::factory()->create(['name' => 'Budaya', 'parent_id' => null]);
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    $direct = Article::factory()->published()->for($parent)->create(['published_at' => now()->subHours(3)]);
    $fromChild = Article::factory()->published()->for($child)->create(['published_at' => now()->subHours(2)]);
    $additional = Article::factory()->published()->create(['published_at' => now()->subHour()]);
    $additional->categories()->attach($parent);
    Article::factory()->published()->create();
    HomepageSection::factory()->create(['category_id' => $parent->id, 'layout' => SectionLayout::Triple, 'item_limit' => 3, 'is_active' => true]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('home.sections', 1)
        ->where('home.sections.0.title', fn ($title) => filled($title))
        ->where('home.sections.0.items', fn ($items) => collect($items)->pluck('id')->sort()->values()->all() === collect([$direct->id, $fromChild->id, $additional->id])->sort()->values()->all()));
});

test('inactive sections and sections without articles are hidden', function () {
    $empty = Category::factory()->create();
    $withArticles = Category::factory()->create();
    Article::factory()->published()->for($withArticles)->create();
    HomepageSection::factory()->create(['category_id' => $empty->id, 'is_active' => true]);
    HomepageSection::factory()->create(['category_id' => $withArticles->id, 'is_active' => false]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('home.sections', 0));
});

test('article cards do not expose author emails or internal fields', function () {
    $author = User::factory()->reporter()->create(['email' => 'rahasia@example.com']);
    Article::factory()->published()->for($author, 'author')->create();

    $this->get(route('home'))
        ->assertDontSee('rahasia@example.com')
        ->assertInertia(fn (Assert $page) => $page->has('home.headlines.0', fn (Assert $card) => $card
            ->hasAll(['id', 'title', 'url', 'excerpt', 'category', 'image', 'publishedAt', 'publishedHuman', 'publishedDate'])
            ->missing('author_id')
            ->missing('status')
            ->missing('content')));
});

test('the layout shares settings, menus with children, and only ads within their schedule', function () {
    $parent = Menu::factory()->create(['location' => 'main', 'parent_id' => null, 'label' => 'Budaya', 'url' => '/category/budaya']);
    Menu::factory()->create(['location' => 'main', 'parent_id' => $parent->id, 'label' => 'Novel', 'url' => '/category/novel']);
    Ad::factory()->create(['position' => 'sidebar', 'name' => 'Kedaluwarsa', 'html_code' => '<b>lama</b>', 'is_active' => true, 'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay()]);
    Ad::factory()->create(['position' => 'sidebar', 'name' => 'Berjalan', 'html_code' => '<b>baru</b>', 'is_active' => true, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('layout.menus.main.0.label', 'Budaya')
        ->where('layout.menus.main.0.children.0.label', 'Novel')
        ->where('layout.sidebarAd.name', 'Berjalan')
        ->missing('layout.headerAd'));
});

test('popular topics rank tags by recent published use and skip unused tags', function () {
    [$quiet, $busy, $unused, $draftOnly] = Tag::factory()->count(4)->create();
    Article::factory()->published()->create(['published_at' => now()->subDays(60)])->tags()->attach($quiet);
    Article::factory()->published()->count(2)->create()->each(fn (Article $article) => $article->tags()->attach($busy));
    Article::factory()->draft()->create()->tags()->attach($draftOnly);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('home.popularTags', [
            ['name' => $busy->name, 'url' => route('tags.show', $busy->slug, absolute: false)],
            ['name' => $quiet->name, 'url' => route('tags.show', $quiet->slug, absolute: false)],
        ]));
});
