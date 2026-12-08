<?php

use App\Livewire\Dashboard\Articles\ArticlePicker;
use App\Livewire\Dashboard\Articles\Form;
use App\Models\Article;
use App\Models\User;
use Livewire\Livewire;

test('the picker lists only published articles matching the search', function () {
    Article::factory()->published()->create(['title' => 'Pemilu Aceh']);
    Article::factory()->draft()->create(['title' => 'Pemilu Draf']);
    Article::factory()->published()->create(['title' => 'Harga Cabai']);

    Livewire::actingAs(User::factory()->contributor()->create())
        ->test(ArticlePicker::class)
        ->set('search', 'Pemilu')
        ->assertSee('Pemilu Aceh')
        ->assertDontSee('Pemilu Draf')
        ->assertDontSee('Harga Cabai');
});

test('the picker shows at most ten results', function () {
    Article::factory()->published()->count(12)->create();

    $results = Livewire::actingAs(User::factory()->reporter()->create())
        ->test(ArticlePicker::class)
        ->instance()
        ->results;

    expect($results)->toHaveCount(10);
});

test('selecting an article dispatches its relative url and closes the dialog', function () {
    $article = Article::factory()->published()->create(['slug' => 'pemilu-aceh', 'title' => 'Pemilu Aceh']);

    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(ArticlePicker::class)
        ->call('open', 'read-also')
        ->call('select', $article->id)
        ->assertDispatched('article-selected', id: $article->id, title: 'Pemilu Aceh', url: '/news/pemilu-aceh', target: 'read-also')
        ->assertDispatched('close-dialog', name: 'article-picker');
});

test('a draft article cannot be selected', function () {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(ArticlePicker::class)
        ->call('select', Article::factory()->draft()->create()->id)
        ->assertNotFound()
        ->assertNotDispatched('article-selected');
});

test('the article editor offers the article link buttons', function () {
    Livewire::actingAs(User::factory()->reporter()->create())
        ->test(Form::class)
        ->assertSee('Tautkan berita')
        ->assertSee('Sisipkan Baca Juga');
});
