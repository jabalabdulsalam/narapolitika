<?php

use App\Livewire\Dashboard\Index;
use App\Models\Article;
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
