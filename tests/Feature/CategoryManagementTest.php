<?php

use App\Livewire\Dashboard\Categories\Index;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Livewire\Livewire;

test('authors cannot open the category page', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.categories.index'))
        ->assertForbidden();
});

test('admins can create a sub-category with a unique slug', function () {
    $parent = Category::factory()->create(['slug' => 'budaya', 'parent_id' => null]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Budaya')
        ->set('parentId', (string) $parent->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Category::latest('id')->first())
        ->slug->toBe('budaya-2')
        ->parent_id->toBe($parent->id);
});

test('a sub-category cannot become the parent of another category', function () {
    $parent = Category::factory()->create(['parent_id' => null]);
    $child = Category::factory()->create(['parent_id' => $parent->id]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Cucu')
        ->set('parentId', (string) $child->id)
        ->call('save')
        ->assertHasErrors(['parentId' => 'exists']);
});

test('a category with sub-categories cannot be nested under another category', function () {
    $category = Category::factory()->create(['parent_id' => null]);
    Category::factory()->create(['parent_id' => $category->id]);
    $otherParent = Category::factory()->create(['parent_id' => null]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('edit', $category->id)
        ->set('parentId', (string) $otherParent->id)
        ->call('save')
        ->assertHasErrors('parentId');

    expect($category->fresh()->parent_id)->toBeNull();
});

test('a category that still has articles cannot be deleted', function () {
    $category = Category::factory()->create();
    Article::factory()->for($category)->create();

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('delete', $category->id)
        ->assertDispatched('toast', type: 'error');

    expect($category->fresh())->not->toBeNull();
});

test('moving a category to a position shifts its siblings and clamps out-of-range positions', function () {
    $first = Category::factory()->create(['parent_id' => null, 'sort_order' => 0]);
    $second = Category::factory()->create(['parent_id' => null, 'sort_order' => 1]);
    $third = Category::factory()->create(['parent_id' => null, 'sort_order' => 2]);

    $component = Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('move', $third->id, 0);

    expect([$third->fresh()->sort_order, $first->fresh()->sort_order, $second->fresh()->sort_order])->toBe([0, 1, 2]);

    $component->call('move', $third->id, 99);

    expect([$first->fresh()->sort_order, $second->fresh()->sort_order, $third->fresh()->sort_order])->toBe([0, 1, 2]);
});
