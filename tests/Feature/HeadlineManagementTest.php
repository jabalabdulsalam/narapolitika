<?php

use App\Livewire\Dashboard\Headlines\Index;
use App\Models\Article;
use App\Models\User;
use Livewire\Livewire;

test('authors cannot open the headline page', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.headlines.index'))
        ->assertForbidden();
});

test('admins can add a published article to the end of the slider', function () {
    Article::factory()->headline(1)->create();
    $article = Article::factory()->published()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('add', $article->id)
        ->assertDispatched('toast', type: 'success');

    expect($article->fresh())->is_headline->toBeTrue()->headline_order->toBe(2);
});

test('the slider holds at most five headlines', function () {
    foreach (range(1, 5) as $order) {
        Article::factory()->headline($order)->create();
    }
    $sixth = Article::factory()->published()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('add', $sixth->id)
        ->assertDispatched('toast', type: 'error');

    expect($sixth->fresh()->is_headline)->toBeFalse();
});

test('unpublished articles cannot become headlines', function (string $state) {
    $article = Article::factory()->{$state}()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('add', $article->id)
        ->assertDispatched('toast', type: 'error');

    expect($article->fresh()->is_headline)->toBeFalse();
})->with(['draft', 'pending', 'scheduled', 'archived']);

test('headlines can be reordered and removed with the order closing up', function () {
    $first = Article::factory()->headline(1)->create();
    $second = Article::factory()->headline(2)->create();
    $third = Article::factory()->headline(3)->create();

    $component = Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('move', $third->id, -1);

    expect([$first->fresh()->headline_order, $third->fresh()->headline_order, $second->fresh()->headline_order])->toBe([1, 2, 3]);

    $component->call('remove', $first->id);

    expect($first->fresh()->is_headline)->toBeFalse()
        ->and([$third->fresh()->headline_order, $second->fresh()->headline_order])->toBe([1, 2]);
});
