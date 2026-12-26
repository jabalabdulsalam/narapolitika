<?php

use App\Livewire\Dashboard\Index;
use App\Models\Article;
use App\Models\ArticleView;
use App\Models\DailyVisit;
use App\Models\User;
use Livewire\Livewire;

test('authors see statistics for their own articles only', function () {
    $author = User::factory()->reporter()->create();
    Article::factory()->published()->for($author, 'author')->create(['views_count' => 40, 'title' => 'Tulisan Saya']);
    Article::factory()->published()->count(3)->create(['views_count' => 1000]);

    Livewire::actingAs($author)
        ->test(Index::class)
        ->assertSet('stats.published', 1)
        ->assertSet('stats.views', 40)
        ->assertSee('Tulisan Saya')
        ->assertDontSee('Antrean tinjauan');
});

test('admins see site-wide statistics and the review queue', function () {
    Article::factory()->published()->count(2)->create();
    Article::factory()->pending()->create(['title' => 'Menunggu Diperiksa']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->assertSet('stats.published', 2)
        ->assertSet('stats.pending', 1)
        ->assertSee('Antrean tinjauan')
        ->assertSee('Menunggu Diperiksa');
});

test('admins see visitor and reader totals compared with the previous period', function () {
    $this->travelTo('2026-12-26 10:00:00');
    $article = Article::factory()->published()->create();
    DailyVisit::factory()->create(['date' => '2026-12-26', 'visitors' => 30, 'page_views' => 90]);
    DailyVisit::factory()->create(['date' => '2026-12-15', 'visitors' => 20, 'page_views' => 50]);
    ArticleView::factory()->for($article)->create(['date' => '2026-12-25', 'count' => 12]);
    ArticleView::factory()->for($article)->create(['date' => '2026-12-17', 'count' => 8]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->set('days', 7)
        ->assertSet('trend.kpis.visitors', ['current' => 30, 'previous' => 20, 'change' => 50.0])
        ->assertSet('trend.kpis.page_views.current', 90)
        ->assertSet('trend.kpis.readers', ['current' => 12, 'previous' => 8, 'change' => 50.0])
        ->assertSet('trend.readers', [0, 0, 0, 0, 0, 12, 0])
        ->assertSee('Penulis teratas');
});

test('weekly popularity ranks by reads in the last seven days, not all-time views', function () {
    $this->travelTo('2026-12-26 10:00:00');
    $classic = Article::factory()->published()->create(['views_count' => 5000]);
    $trending = Article::factory()->published()->create(['views_count' => 40]);
    ArticleView::factory()->for($classic)->create(['date' => '2026-12-01', 'count' => 5000]);
    ArticleView::factory()->for($trending)->create(['date' => '2026-12-24', 'count' => 40]);

    $component = Livewire::actingAs(User::factory()->admin()->create())->test(Index::class);

    expect($component->get('popular')['week']->pluck('id')->all())->toBe([$trending->id])
        ->and($component->get('popular')['all']->pluck('id')->all())->toBe([$classic->id, $trending->id]);
});

test('authors only see readers of their own articles and no site-wide visitor data', function () {
    $this->travelTo('2026-12-26 10:00:00');
    $author = User::factory()->reporter()->create();
    $own = Article::factory()->published()->for($author, 'author')->create();
    ArticleView::factory()->for($own)->create(['date' => '2026-12-26', 'count' => 7]);
    ArticleView::factory()->for(Article::factory()->published())->create(['date' => '2026-12-26', 'count' => 900]);
    DailyVisit::factory()->create(['date' => '2026-12-26', 'visitors' => 500]);

    Livewire::actingAs($author)
        ->test(Index::class)
        ->assertSet('trend.kpis.readers.current', 7)
        ->assertSet('trend.kpis.visitors.current', 0)
        ->assertDontSee('Pengunjung')
        ->assertDontSee('Penulis teratas');
});
