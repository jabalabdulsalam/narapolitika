<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\SlugRedirect;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('a published article shows its detail with breadcrumb, author link, tags, and date in WIB', function () {
    $parent = Category::factory()->create(['name' => 'Budaya', 'slug' => 'budaya', 'parent_id' => null]);
    $category = Category::factory()->create(['name' => 'Novel', 'slug' => 'novel', 'parent_id' => $parent->id]);
    $author = User::factory()->reporter()->create(['name' => 'Rina', 'username' => 'rina', 'email' => 'rina@example.com']);
    $article = Article::factory()->published()->for($author, 'author')->for($category)->create([
        'slug' => 'judul-berita',
        'published_at' => '2026-12-04 15:05:00',
        'content' => '<p>Isi <strong>berita</strong></p>',
    ]);
    $article->tags()->attach(Tag::factory()->create(['name' => 'Sastra', 'slug' => 'sastra']));

    $this->get(route('articles.show', 'judul-berita'))
        ->assertOk()
        ->assertDontSee('rina@example.com')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Article/Show')
            ->where('article.breadcrumb.0.name', 'Budaya')
            ->where('article.breadcrumb.1.name', 'Novel')
            ->where('article.author.url', route('authors.show', 'rina', absolute: false))
            ->missing('article.author.email')
            ->where('article.tags.0.url', route('tags.show', 'sastra', absolute: false))
            ->where('article.publishedLabel', '04 Desember 2026, 15:05 WIB')
            ->where('article.content', '<p>Isi <strong>berita</strong></p>'));
});

test('unpublished or future articles return 404', function (string $state) {
    Article::factory()->{$state}()->create(['slug' => 'rahasia']);

    $this->get(route('articles.show', 'rahasia'))->assertNotFound();
})->with(['draft', 'pending', 'scheduled', 'rejected', 'archived']);

test('an old slug redirects permanently to the current one', function () {
    $article = Article::factory()->published()->create(['slug' => 'slug-baru']);
    SlugRedirect::create(['article_id' => $article->id, 'old_slug' => 'slug-lama']);

    $this->get(route('articles.show', 'slug-lama'))->assertRedirect(route('articles.show', 'slug-baru'))->assertStatus(301);
});

test('views are counted once per session and never for bots', function () {
    $article = Article::factory()->published()->create(['views_count' => 0]);
    $browser = ['User-Agent' => 'Mozilla/5.0 (Macintosh) Safari/605.1.15'];

    $this->withHeaders($browser)->get(route('articles.show', $article->slug));
    $this->withHeaders($browser)->get(route('articles.show', $article->slug));
    $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get(route('articles.show', $article->slug));

    expect($article->fresh()->views_count)->toBe(1)
        ->and($article->views()->sole()->count)->toBe(1);
});

test('Bacaan Lainnya lists articles with a shared tag first, then the same category', function () {
    $category = Category::factory()->create();
    $tag = Tag::factory()->create();
    $article = Article::factory()->published()->for($category)->create();
    $article->tags()->attach($tag);
    $sameTag = Article::factory()->published()->create(['published_at' => now()->subDays(5)]);
    $sameTag->tags()->attach($tag);
    $sameCategory = Article::factory()->published()->for($category)->create(['published_at' => now()->subHour()]);
    Article::factory()->published()->create();

    $this->get(route('articles.show', $article->slug))->assertInertia(fn (Assert $page) => $page
        ->has('related', 2)
        ->where('related.0.id', $sameTag->id)
        ->where('related.1.id', $sameCategory->id));
});

test('a category page lists 20 articles per page, including sub-categories', function () {
    $parent = Category::factory()->create(['slug' => 'budaya', 'parent_id' => null]);
    $child = Category::factory()->create(['parent_id' => $parent->id]);
    Article::factory()->published()->for($parent)->count(15)->create();
    Article::factory()->published()->for($child)->count(10)->create();
    Article::factory()->published()->count(3)->create();

    $this->get(route('categories.show', ['slug' => 'budaya', 'page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->component('Category/Show')
        ->where('articles.total', 25)
        ->where('articles.currentPage', 2)
        ->where('articles.lastPage', 2)
        ->has('articles.items', 5));
});

test('inactive categories and unknown tags return 404', function () {
    Category::factory()->create(['slug' => 'lama', 'is_active' => false]);

    $this->get(route('categories.show', 'lama'))->assertNotFound();
    $this->get(route('tags.show', 'tidak-ada'))->assertNotFound();
});

test('the archive filters by month', function () {
    $november = Article::factory()->published()->create(['published_at' => '2026-11-15 10:00:00']);
    Article::factory()->published()->create(['published_at' => '2026-10-15 10:00:00']);

    $this->get(route('articles.index', ['bulan' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->component('Article/Index')
        ->where('selectedMonth', '2026-11')
        ->has('articles.items', 1)
        ->where('articles.items.0.id', $november->id));
});

test('search is rate limited', function () {
    foreach (range(1, 30) as $attempt) {
        $this->get(route('search', ['q' => 'x']))->assertOk();
    }

    $this->get(route('search', ['q' => 'x']))->assertTooManyRequests();
});

test('the article page sends the table of contents and leaves read-also articles out of related', function () {
    $tag = Tag::factory()->create();
    $linked = Article::factory()->published()->create();
    $other = Article::factory()->published()->create();
    $linked->tags()->attach($tag);
    $other->tags()->attach($tag);
    $article = Article::factory()->published()->create([
        'content' => "<h2>Satu</h2><p>a</p><h2>Dua</h2><aside data-article-id=\"{$linked->id}\"></aside>",
    ]);
    $article->tags()->attach($tag);

    $this->get(route('articles.show', $article->slug))->assertInertia(fn (Assert $page) => $page
        ->has('article.toc', 2)
        ->where('article.toc.0.id', 'satu')
        ->where('related', fn ($related): bool => collect($related)->pluck('id')->doesntContain($linked->id)
            && collect($related)->pluck('id')->contains($other->id)));
});
