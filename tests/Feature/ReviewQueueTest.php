<?php

use App\Enums\ArticleStatus;
use App\Livewire\Dashboard\Articles\Form;
use App\Livewire\Dashboard\Reviews\Index;
use App\Models\Article;
use App\Models\User;
use Livewire\Livewire;

test('authors cannot open the review queue', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.reviews.index'))
        ->assertForbidden();
});

test('the queue lists pending articles oldest first and selects the oldest', function () {
    $newer = Article::factory()->pending()->create(['title' => 'Baru', 'updated_at' => now()->subHour()]);
    $older = Article::factory()->pending()->create(['title' => 'Lama', 'updated_at' => now()->subDay()]);
    Article::factory()->draft()->create(['title' => 'Masih Draf']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->assertSet('selectedId', $older->id)
        ->assertSeeInOrder(['Lama', 'Baru'])
        ->assertDontSee('Masih Draf');
});

test('admins can publish the selected article', function () {
    $article = Article::factory()->pending()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('publish')
        ->assertDispatched('toast', type: 'success');

    expect($article->fresh()->status)->toBe(ArticleStatus::Published);
});

test('scheduling requires a time in the future', function () {
    $article = Article::factory()->pending()->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->set('scheduledAt', now()->subHour()->format('Y-m-d\TH:i'))
        ->call('schedule')
        ->assertHasErrors(['scheduledAt' => 'after']);

    expect($article->fresh()->status)->toBe(ArticleStatus::Pending);
});

test('admins can schedule the selected article', function () {
    $article = Article::factory()->pending()->create();
    $at = now()->addDay()->startOfMinute();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->set('scheduledAt', $at->format('Y-m-d\TH:i'))
        ->call('schedule')
        ->assertHasNoErrors();

    expect($article->fresh())
        ->status->toBe(ArticleStatus::Scheduled)
        ->published_at->equalTo($at)->toBeTrue();
});

test('rejecting requires a note and the author sees it in the editor', function () {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->pending()->for($author, 'author')->create();

    $review = Livewire::actingAs(User::factory()->admin()->create(['name' => 'Redaktur Pelaksana']))
        ->test(Index::class)
        ->call('reject')
        ->assertHasErrors(['note' => 'required']);

    $review->set('note', 'Tambahkan konfirmasi narasumber.')->call('reject')->assertHasNoErrors();

    expect($article->fresh()->status)->toBe(ArticleStatus::Rejected);

    Livewire::actingAs($author)
        ->test(Form::class, ['article' => $article->fresh()])
        ->assertSee('Artikel perlu revisi oleh Redaktur Pelaksana')
        ->assertSee('Tambahkan konfirmasi narasumber.');
});

test('an author can submit a draft from the editor', function () {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->draft()->for($author, 'author')->create();

    Livewire::actingAs($author)
        ->test(Form::class, ['article' => $article])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard.articles.index'));

    expect($article->fresh()->status)->toBe(ArticleStatus::Pending);
});

test('an author cannot use the admin publish shortcut', function () {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->draft()->for($author, 'author')->create();

    Livewire::actingAs($author)
        ->test(Form::class, ['article' => $article])
        ->call('publishNow')
        ->assertForbidden();

    expect($article->fresh()->status)->toBe(ArticleStatus::Draft);
});

test('an admin can publish their own draft from the editor, logging both steps', function () {
    $admin = User::factory()->admin()->create();
    $article = Article::factory()->draft()->for($admin, 'author')->create();

    Livewire::actingAs($admin)
        ->test(Form::class, ['article' => $article])
        ->call('publishNow')
        ->assertHasNoErrors();

    expect($article->fresh()->status)->toBe(ArticleStatus::Published)
        ->and($article->statusLogs()->orderBy('id')->pluck('to_status')->map->value->all())->toBe(['pending', 'published']);
});
