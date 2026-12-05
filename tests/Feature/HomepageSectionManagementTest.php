<?php

use App\Enums\SectionLayout;
use App\Livewire\Dashboard\Homepage\Index;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\User;
use Livewire\Livewire;

test('admins can add a category section, titled after the category by default', function () {
    $category = Category::factory()->create(['name' => 'Olahraga']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('create')
        ->set('categoryId', (string) $category->id)
        ->assertSet('title', 'Olahraga')
        ->set('layout', 'feature')
        ->set('itemLimit', 5)
        ->call('save')
        ->assertHasNoErrors();

    expect(HomepageSection::sole())
        ->category_id->toBe($category->id)
        ->layout->toBe(SectionLayout::Feature)
        ->item_limit->toBe(5);
});

test('the article count must be between 1 and 20', function (int $limit) {
    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('create')
        ->set('title', 'Daerah')
        ->set('categoryId', (string) Category::factory()->create()->id)
        ->set('itemLimit', $limit)
        ->call('save')
        ->assertHasErrors(['itemLimit' => 'between']);
})->with([0, 21]);
