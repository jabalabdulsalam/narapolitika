<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;

test('published scope only includes published articles whose publish time has passed', function () {
    $visible = Article::factory()->published()->create();
    Article::factory()->published()->create(['published_at' => now()->addHour()]);
    Article::factory()->scheduled()->create();
    Article::factory()->pending()->create();
    Article::factory()->draft()->create();

    expect(Article::published()->pluck('id')->all())->toBe([$visible->id]);
});

test('article casts status to enum and loads its relations', function () {
    $article = Article::factory()->published()->create();
    $extraCategory = Category::factory()->create();
    $tag = Tag::factory()->create();

    $article->categories()->attach($extraCategory);
    $article->tags()->attach($tag);

    $article->refresh()->load(['author', 'category', 'categories', 'tags']);

    expect($article->status)->toBe(ArticleStatus::Published)
        ->and($article->author->articles->pluck('id'))->toContain($article->id)
        ->and($article->categories->pluck('id')->all())->toBe([$extraCategory->id])
        ->and($article->tags->pluck('id')->all())->toBe([$tag->id]);
});

test('soft deleted articles are excluded from the published scope', function () {
    $article = Article::factory()->published()->create();

    $article->delete();

    expect(Article::published()->exists())->toBeFalse()
        ->and(Article::withTrashed()->find($article->id))->not->toBeNull();
});
