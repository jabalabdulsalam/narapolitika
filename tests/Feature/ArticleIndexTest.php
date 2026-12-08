<?php

use App\Livewire\Dashboard\Articles\Index;
use App\Models\Article;
use App\Models\User;
use Livewire\Livewire;

test('authors only see their own articles', function () {
    $author = User::factory()->reporter()->create();
    Article::factory()->for($author, 'author')->create(['title' => 'Tulisan Saya']);
    Article::factory()->create(['title' => 'Tulisan Orang Lain']);

    Livewire::actingAs($author)
        ->test(Index::class)
        ->assertSee('Tulisan Saya')
        ->assertDontSee('Tulisan Orang Lain');
});

test('admins can filter articles by search, status, and author', function () {
    $writer = User::factory()->reporter()->create();
    Article::factory()->published()->for($writer, 'author')->create(['title' => 'Banjir Bandang']);
    Article::factory()->draft()->for($writer, 'author')->create(['title' => 'Banjir Rob']);
    Article::factory()->published()->create(['title' => 'Gempa Bumi']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->set('search', 'Banjir')
        ->set('status', 'published')
        ->set('authorId', (string) $writer->id)
        ->assertSee('Banjir Bandang')
        ->assertDontSee('Banjir Rob')
        ->assertDontSee('Gempa Bumi');
});

test('an author cannot delete another author\'s article by id', function () {
    $article = Article::factory()->create();

    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Index::class)
        ->call('delete', $article->id)
        ->assertNotFound();

    expect($article->fresh()->trashed())->toBeFalse();
});

test('bulk delete skips articles the author may no longer change', function () {
    $author = User::factory()->reporter()->create();
    $draft = Article::factory()->draft()->for($author, 'author')->create();
    $pending = Article::factory()->pending()->for($author, 'author')->create();
    $foreign = Article::factory()->draft()->create();

    Livewire::actingAs($author)
        ->test(Index::class)
        ->set('selected', [(string) $draft->id, (string) $pending->id, (string) $foreign->id])
        ->call('deleteSelected')
        ->assertDispatched('toast', message: '1 artikel dihapus, 2 dilewati karena tidak dapat dihapus.');

    expect($draft->fresh()->trashed())->toBeTrue()
        ->and($pending->fresh()->trashed())->toBeFalse()
        ->and($foreign->fresh()->trashed())->toBeFalse();
});
