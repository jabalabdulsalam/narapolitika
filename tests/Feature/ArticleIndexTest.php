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
    $published = Article::factory()->published()->for($author, 'author')->create();
    $foreign = Article::factory()->draft()->create();

    Livewire::actingAs($author)
        ->test(Index::class)
        ->set('selected', [(string) $draft->id, (string) $published->id, (string) $foreign->id])
        ->call('deleteSelected')
        ->assertDispatched('toast', message: '1 artikel dihapus, 2 dilewati karena tidak dapat dihapus.');

    expect($draft->fresh()->trashed())->toBeTrue()
        ->and($published->fresh()->trashed())->toBeFalse()
        ->and($foreign->fresh()->trashed())->toBeFalse();
});

test('a contributor can delete their own draft but not an article in the editorial workflow', function (string $state, bool $deletable) {
    $contributor = User::factory()->contributor()->create();
    $article = Article::factory()->{$state}()->for($contributor, 'author')->create();

    $component = Livewire::actingAs($contributor)->test(Index::class)->call('delete', $article->id);

    $deletable ? $component->assertOk() : $component->assertForbidden();
    expect($article->fresh()->trashed())->toBe($deletable);
})->with([
    'draf' => ['draft', true],
    'perlu revisi' => ['rejected', false],
    'dalam review' => ['pending', false],
    'terjadwal' => ['scheduled', false],
    'dipublikasikan' => ['published', false],
]);

test('authors see action buttons that match what they may do with each article', function (string $role) {
    $author = User::factory()->{$role}()->create();
    Article::factory()->draft()->for($author, 'author')->create(['title' => 'Tulisan draf']);
    Article::factory()->published()->for($author, 'author')->create(['title' => 'Tulisan terbit']);

    Livewire::actingAs($author)
        ->test(Index::class)
        ->assertSeeHtml('aria-label="Pratinjau Tulisan draf"')
        ->assertSeeHtml('aria-label="Edit Tulisan draf"')
        ->assertSeeHtml('aria-label="Ajukan Tulisan draf untuk ditinjau"')
        ->assertSeeHtml('aria-label="Hapus Tulisan draf"')
        ->assertSeeHtml('aria-label="Pratinjau Tulisan terbit"')
        ->assertDontSeeHtml('aria-label="Edit Tulisan terbit"')
        ->assertDontSeeHtml('aria-label="Hapus Tulisan terbit"')
        ->assertDontSeeHtml('aria-label="Tarik Tulisan terbit ke draf"');
})->with(['contributor', 'reporter']);
