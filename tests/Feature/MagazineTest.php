<?php

use App\Enums\MagazineLayout;
use App\Livewire\Dashboard\Magazines\Edit;
use App\Livewire\Dashboard\Magazines\Index;
use App\Models\Article;
use App\Models\MagazineIssue;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-28 06:00')));

test('the command drafts the most-read articles of last month', function () {
    $this->travelTo(Carbon::parse('2027-01-01 06:00'));
    $popular = Article::factory()->published()->create(['published_at' => '2026-12-15 10:00', 'views_count' => 500]);
    $quiet = Article::factory()->published()->create(['published_at' => '2026-12-01 00:00', 'views_count' => 10]);
    Article::factory()->published()->create(['published_at' => '2026-11-30 23:59']);
    Article::factory()->published()->create(['published_at' => '2027-01-01 00:00']);
    Article::factory()->draft()->create(['published_at' => '2026-12-22 10:00']);

    $this->artisan('magazine:generate')->assertSuccessful();
    $this->travelTo(Carbon::parse('2027-01-20 06:00'));
    $this->artisan('magazine:generate')->assertSuccessful();

    $issue = MagazineIssue::sole();
    expect($issue)
        ->slug->toBe('2026-12')
        ->title->toBe('E-Tabloid Desember 2026')
        ->period_end->toDateString()->toBe('2026-12-31')
        ->published_at->toBeNull()
        ->and($issue->periodLabel())->toBe('Desember 2026')
        ->and($issue->articles->pluck('id')->all())->toBe([$popular->id, $quiet->id]);
});

test('no issue is created for a month without articles', function () {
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
        ->where('issues.0.articleCount', 1)
        ->where('issues.0.edition', 1)
        ->where('issues.0.headline', $lead->title));

    $this->get(route('magazines.read', $issue->slug))->assertInertia(fn (Assert $page) => $page
        ->component('Magazine/Show')
        ->where('closeUrl', route('magazines.show', $issue->slug, absolute: false))
        ->where('issue.pages.0.article.id', $lead->id)
        ->has('issue.pages', 1)
        ->where('issue.pages.0.number', 2)
        ->where('issue.pages.0.content', $lead->content));

    $this->get(route('magazines.show', $draft->slug))->assertNotFound();
    $this->get(route('magazines.read', $draft->slug))->assertNotFound();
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

test('editors can choose a page layout and a cover, and the public reader receives them', function () {
    $issue = MagazineIssue::factory()->published()->create();
    $cover = Media::factory()->create();
    [$lead, $second] = Article::factory()->published()->count(2)->create(['featured_media_id' => Media::factory()]);
    $issue->articles()->attach([$lead->id => ['position' => 1], $second->id => ['position' => 2]]);

    Livewire::actingAs(User::factory()->editor()->create())
        ->test(Edit::class, ['issue' => $issue])
        ->call('setLayout', $second->id, MagazineLayout::PhotoOneColumnThird->value)
        ->dispatch('media-selected', id: $cover->id, target: 'magazine-cover')
        ->assertDispatched('toast', type: 'success');

    $this->get(route('magazines.read', $issue->slug))->assertInertia(fn (Assert $page) => $page
        ->where('issue.cover.large', $cover->variantUrl('large'))
        ->where('seo.image', $cover->variantUrl('large'))
        ->where('issue.pages.0.layout', MagazineLayout::PhotoTwoColumns->value)
        ->where('issue.pages.1.layout', MagazineLayout::PhotoOneColumnThird->value));
});

test('automatic layouts vary by position and articles without a photo are text only', function () {
    expect(MagazineLayout::resolve(null, 0, true))->toBe(MagazineLayout::PhotoTwoColumns)
        ->and(MagazineLayout::resolve(null, 1, true))->toBe(MagazineLayout::PhotoOneColumn)
        ->and(MagazineLayout::resolve(null, 4, true))->toBe(MagazineLayout::PhotoTwoColumns)
        ->and(MagazineLayout::resolve(MagazineLayout::PhotoThreeColumns, 0, false))->toBe(MagazineLayout::TextOnly);
});

test('editions are numbered within their year, oldest first', function () {
    $december = MagazineIssue::factory()->published()->create(['week_start' => '2026-12-14', 'slug' => '2026-w51']);
    $january = MagazineIssue::factory()->published()->create(['week_start' => '2027-01-11', 'slug' => '2027-w02']);
    $november = MagazineIssue::factory()->published()->create(['week_start' => '2026-11-30', 'slug' => '2026-w49']);

    $this->get(route('magazines.index'))->assertInertia(fn (Assert $page) => $page
        ->where('issues.0.url', route('magazines.show', $january->slug, absolute: false))
        ->where('issues.0.edition', 1)
        ->where('issues.1.url', route('magazines.show', $december->slug, absolute: false))
        ->where('issues.1.edition', 2)
        ->where('issues.2.url', route('magazines.show', $november->slug, absolute: false))
        ->where('issues.2.edition', 1));
});

test('old /majalah links redirect permanently to the e-tabloid', function () {
    $this->get('/majalah')->assertRedirect('/e-tabloid')->assertStatus(301);
    $this->get('/majalah/2026-12')->assertRedirect('/e-tabloid/2026-12')->assertStatus(301);
});

test('editors can delete an issue without deleting its articles', function () {
    $issue = MagazineIssue::factory()->published()->create();
    $article = Article::factory()->published()->create();
    $issue->articles()->attach($article->id, ['position' => 1]);

    Livewire::actingAs(User::factory()->editor()->create())
        ->test(Index::class)
        ->assertSee(route('magazines.show', $issue->slug))
        ->call('delete', $issue->id)
        ->assertDispatched('toast');

    expect(MagazineIssue::count())->toBe(0)
        ->and($article->fresh())->not->toBeNull();
});

test('the migration turns legacy weekly issues into monthly ones, merging when the month already has an issue', function () {
    $november = MagazineIssue::factory()->create(['title' => 'E-Tabloid November 2026', 'slug' => '2026-11', 'week_start' => '2026-11-01', 'period_end' => '2026-11-30']);
    $inNovember = Article::factory()->published()->create();
    $november->articles()->attach($inNovember->id, ['position' => 1]);
    $mergedWeek = MagazineIssue::factory()->create(['slug' => '2026-w46', 'week_start' => '2026-11-09', 'period_end' => '2026-11-15']);
    $moved = Article::factory()->published()->create();
    $mergedWeek->articles()->attach([$inNovember->id => ['position' => 1], $moved->id => ['position' => 2]]);
    $decemberWeek = MagazineIssue::factory()->published()->create(['title' => 'E-Tabloid 30 Nov – 06 Des 2026', 'slug' => '2026-w49', 'week_start' => '2026-11-30', 'period_end' => '2026-12-06']);

    (require database_path('migrations/2026_12_30_225605_convert_legacy_weekly_magazine_issues_to_monthly.php'))->up();

    expect(MagazineIssue::find($mergedWeek->id))->toBeNull()
        ->and($november->articles()->orderBy('position')->pluck('articles.id')->all())->toBe([$inNovember->id, $moved->id])
        ->and($decemberWeek->fresh())
        ->slug->toBe('2026-w49')
        ->title->toBe('E-Tabloid Desember 2026')
        ->periodLabel()->toBe('Desember 2026');
});

test('an issue without a cover is shared with its lead article photo', function () {
    $issue = MagazineIssue::factory()->published()->create();
    $lead = Article::factory()->published()->create(['featured_media_id' => Media::factory()]);
    $issue->articles()->attach($lead->id, ['position' => 1]);

    $this->get(route('magazines.show', $issue->slug))
        ->assertSee('property="og:image" content="'.$lead->featuredMedia->variantUrl('large').'"', false);
});

test('the issue page lists its published articles in order and links other issues', function () {
    $older = MagazineIssue::factory()->published()->create(['week_start' => '2026-11-01', 'slug' => '2026-11']);
    $issue = MagazineIssue::factory()->published()->create(['week_start' => '2026-12-01', 'slug' => '2026-12']);
    $draft = MagazineIssue::factory()->create(['week_start' => '2027-01-01', 'slug' => '2027-01']);
    [$lead, $second] = Article::factory()->published()->count(2)->create();
    $withdrawn = Article::factory()->archived()->create();
    $issue->articles()->attach([$second->id => ['position' => 2], $lead->id => ['position' => 1], $withdrawn->id => ['position' => 3]]);

    $this->get(route('magazines.show', $issue->slug))->assertInertia(fn (Assert $page) => $page
        ->component('Magazine/Detail')
        ->where('detail.issue.edition', 2)
        ->where('detail.issue.headline', $lead->title)
        ->where('detail.issue.readUrl', route('magazines.read', $issue->slug, absolute: false))
        ->where('detail.contents', [
            ['id' => $lead->id, 'title' => $lead->title, 'category' => $lead->category?->name],
            ['id' => $second->id, 'title' => $second->title, 'category' => $second->category?->name],
        ])
        ->has('detail.others', 1)
        ->where('detail.others.0.url', route('magazines.show', $older->slug, absolute: false))
        ->where('seo.canonical', route('magazines.show', $issue->slug))
        ->missing('issue')
        ->loadDeferredProps(fn (Assert $reload) => $reload->where('issue.pages.0.article.id', $lead->id)));
});
