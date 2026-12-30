<?php

use App\Livewire\Dashboard\Magazines\Edit;
use App\Models\Article;
use App\Models\MagazineIssue;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-28 06:00')));

test('the weekly command drafts last week\'s most-read articles in order', function () {
    $popular = Article::factory()->published()->create(['published_at' => '2026-12-23 10:00', 'views_count' => 500]);
    $quiet = Article::factory()->published()->create(['published_at' => '2026-12-21 00:00', 'views_count' => 10]);
    Article::factory()->published()->create(['published_at' => '2026-12-20 23:59']);
    Article::factory()->published()->create(['published_at' => '2026-12-28 00:00']);
    Article::factory()->draft()->create(['published_at' => '2026-12-22 10:00']);

    $this->artisan('magazine:generate')->assertSuccessful();
    $this->artisan('magazine:generate')->assertSuccessful();

    $issue = MagazineIssue::sole();
    expect($issue)
        ->slug->toBe('2026-w52')
        ->published_at->toBeNull()
        ->and($issue->articles->pluck('id')->all())->toBe([$popular->id, $quiet->id]);
});

test('no issue is created for a week without articles', function () {
    $this->artisan('magazine:generate')->assertSuccessful();

    expect(MagazineIssue::count())->toBe(0);
});

test('authors cannot manage the magazine', function () {
    $issue = MagazineIssue::factory()->create();

    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.magazines.edit', $issue))
        ->assertForbidden();
});

test('editors can reorder, remove, and publish articles in an issue', function () {
    $issue = MagazineIssue::factory()->create();
    [$first, $second, $third] = Article::factory()->published()->count(3)->create();
    $issue->articles()->attach([$first->id => ['position' => 1], $second->id => ['position' => 2], $third->id => ['position' => 3]]);

    Livewire::actingAs(User::factory()->editor()->create())
        ->test(Edit::class, ['issue' => $issue])
        ->call('move', $third->id, 1)
        ->call('remove', $first->id)
        ->call('togglePublished')
        ->assertDispatched('toast', type: 'success');

    expect($issue->fresh()->articles->pluck('pivot.position', 'id')->all())->toBe([$third->id => 1, $second->id => 2])
        ->and($issue->fresh()->published_at)->not->toBeNull();
});

test('an empty issue cannot be published', function () {
    $issue = MagazineIssue::factory()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Edit::class, ['issue' => $issue])
        ->call('togglePublished')
        ->assertDispatched('toast', type: 'error');

    expect($issue->fresh()->published_at)->toBeNull();
});

test('the public sees only published issues and only published articles in them', function () {
    $issue = MagazineIssue::factory()->published()->create();
    $lead = Article::factory()->published()->create();
    $withdrawn = Article::factory()->archived()->create();
    $issue->articles()->attach([$lead->id => ['position' => 1], $withdrawn->id => ['position' => 2]]);
    $draft = MagazineIssue::factory()->create();

    $this->get(route('magazines.index'))->assertInertia(fn (Assert $page) => $page
        ->component('Magazine/Index')
        ->has('issues', 1)
        ->where('issues.0.articleCount', 1));

    $this->get(route('magazines.show', $issue->slug))->assertInertia(fn (Assert $page) => $page
        ->component('Magazine/Show')
        ->where('issue.lead.id', $lead->id)
        ->has('issue.sections', 0));

    $this->get(route('magazines.show', $draft->slug))->assertNotFound();
});

test('editors can add a published article to an issue once', function () {
    $issue = MagazineIssue::factory()->create();
    $existing = Article::factory()->published()->create();
    $issue->articles()->attach($existing->id, ['position' => 1]);
    $article = Article::factory()->published()->create();

    $component = Livewire::actingAs(User::factory()->editor()->create())
        ->test(Edit::class, ['issue' => $issue])
        ->dispatch('article-selected', id: $article->id, title: $article->title, url: '/news/x', target: 'magazine')
        ->assertDispatched('toast', type: 'success');

    expect($issue->fresh()->articles->pluck('pivot.position', 'id')->all())->toBe([$existing->id => 1, $article->id => 2]);

    $component->dispatch('article-selected', id: $article->id, title: $article->title, url: '/news/x', target: 'magazine')
        ->assertDispatched('toast', type: 'error');

    expect($issue->fresh()->articles)->toHaveCount(2);
});

test('only published articles can be added to an issue', function () {
    $issue = MagazineIssue::factory()->create();
    $draft = Article::factory()->create();

    Livewire::actingAs(User::factory()->editor()->create())
        ->test(Edit::class, ['issue' => $issue])
        ->dispatch('article-selected', id: $draft->id, title: $draft->title, url: '/news/x', target: 'magazine')
        ->assertNotFound();

    expect($issue->fresh()->articles)->toBeEmpty();
});
