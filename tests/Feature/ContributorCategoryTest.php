<?php

use App\DTOs\ArticleData;
use App\Livewire\Dashboard\Articles\Form;
use App\Livewire\Dashboard\Categories\Index as CategoriesIndex;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\ArticleService;
use Livewire\Livewire;

test('a contributor cannot choose a category closed to contributors', function () {
    Livewire::actingAs(User::factory()->contributor()->create())->test(Form::class)
        ->set('form.title', 'Opini Saya')
        ->set('form.categoryId', (string) Category::factory()->create()->id)
        ->call('save')
        ->assertHasErrors('form.categoryId');
});

test('a contributor cannot add a closed category as an additional category', function () {
    $open = Category::factory()->create(['is_open_to_contributors' => true]);

    Livewire::actingAs(User::factory()->contributor()->create())->test(Form::class)
        ->set('form.title', 'Opini Saya')
        ->set('form.categoryId', (string) $open->id)
        ->set('form.additionalCategoryIds', [(string) Category::factory()->create()->id])
        ->call('save')
        ->assertHasErrors('form.additionalCategoryIds.0');
});

test('a contributor can write in a category open to contributors', function () {
    $open = Category::factory()->create(['is_open_to_contributors' => true]);

    Livewire::actingAs(User::factory()->contributor()->create())->test(Form::class)
        ->set('form.title', 'Opini Saya')
        ->set('form.categoryId', (string) $open->id)
        ->call('save')
        ->assertHasNoErrors();
});

test('contributors only see open categories in the editor', function () {
    $open = Category::factory()->create(['name' => 'Opini', 'is_open_to_contributors' => true]);
    Category::factory()->create(['name' => 'Politik']);

    $options = Livewire::actingAs(User::factory()->contributor()->create())->test(Form::class)->instance()->categoryOptions;

    expect($options->pluck('id')->all())->toBe([$open->id]);
});

test('an editor cannot move a contributor article into a closed category', function () {
    $article = Article::factory()->pending()
        ->for(User::factory()->contributor(), 'author')
        ->for(Category::factory()->state(['is_open_to_contributors' => true]))
        ->create();

    Livewire::actingAs(User::factory()->editor()->create())->test(Form::class, ['article' => $article])
        ->set('form.categoryId', (string) Category::factory()->create()->id)
        ->call('save')
        ->assertHasErrors('form.categoryId');
});

test('reporters may write in any category', function () {
    Livewire::actingAs(User::factory()->reporter()->create())->test(Form::class)
        ->set('form.title', 'Berita')
        ->set('form.categoryId', (string) Category::factory()->create()->id)
        ->call('save')
        ->assertHasNoErrors();
});

test('the service rejects a contributor article in a closed category', function () {
    $data = ArticleData::fromArray(['title' => 'X', 'content' => '', 'category_id' => Category::factory()->create()->id]);

    app(ArticleService::class)->create($data, User::factory()->contributor()->create());
})->throws(DomainException::class, 'Kontributor hanya dapat menulis di rubrik yang dibuka untuk kontributor.');

test('admins can open a category to contributors', function () {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(CategoriesIndex::class)
        ->call('create')
        ->set('name', 'Opini')
        ->set('isOpenToContributors', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(Category::latest('id')->first()->is_open_to_contributors)->toBeTrue();
});
