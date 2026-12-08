<?php

use App\Enums\ArticleStatus;
use App\Exceptions\InvalidArticleTransition;
use App\Livewire\Dashboard\Articles\Index;
use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use App\Services\ArticleService;
use App\Services\ArticleWorkflowService;
use Livewire\Livewire;

test('editors can open the review queue and headlines but not admin pages', function () {
    $editor = User::factory()->editor()->create();

    $this->actingAs($editor)->get(route('dashboard.reviews.index'))->assertOk();
    $this->actingAs($editor)->get(route('dashboard.headlines.index'))->assertOk();

    foreach (['dashboard.users.index', 'dashboard.settings', 'dashboard.categories.index', 'dashboard.menus.index'] as $route) {
        $this->actingAs($editor)->get(route($route))->assertForbidden();
    }
});

test('reporters and contributors cannot open the review queue or headlines', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get(route('dashboard.reviews.index'))->assertForbidden();
    $this->actingAs($user)->get(route('dashboard.headlines.index'))->assertForbidden();
})->with(['reporter', 'contributor']);

test('editors can publish and reject pending articles', function () {
    $editor = User::factory()->editor()->create();
    $workflow = app(ArticleWorkflowService::class);
    $published = Article::factory()->pending()->create();
    $rejected = Article::factory()->pending()->create();

    $workflow->publish($published, $editor);
    $workflow->reject($rejected, $editor, 'Sumber kurang.');

    expect($published->fresh()->status)->toBe(ArticleStatus::Published)
        ->and($rejected->fresh()->status)->toBe(ArticleStatus::Rejected);
});

test('a contributor cannot publish through the workflow', function () {
    app(ArticleWorkflowService::class)->publish(Article::factory()->pending()->create(), User::factory()->contributor()->create());
})->throws(InvalidArticleTransition::class);

test('editors can edit another writer\'s pending article but not delete it', function () {
    $editor = User::factory()->editor()->create();
    $article = Article::factory()->pending()->create();

    expect($editor->can('update', $article))->toBeTrue()
        ->and($editor->can('delete', $article))->toBeFalse();
});

test('editors see all media and every article in the list', function () {
    $editor = User::factory()->editor()->create();
    $article = Article::factory()->draft()->create(['title' => 'Milik Orang Lain']);

    expect($editor->can('view', Media::factory()->create()))->toBeTrue();

    Livewire::actingAs($editor)->test(Index::class)->assertSee($article->title);
});

test('editors may change the slug of a published article', function () {
    $article = Article::factory()->published()->create();

    expect(app(ArticleService::class)->isSlugLocked($article, User::factory()->editor()->create()))->toBeFalse()
        ->and(app(ArticleService::class)->isSlugLocked($article, User::factory()->reporter()->create()))->toBeTrue();
});
