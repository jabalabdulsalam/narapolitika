<?php

use App\Enums\MenuLocation;
use App\Livewire\Dashboard\Menus\Index;
use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admins can add a category link to the selected location, storing only that target', function () {
    $category = Category::factory()->create();

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('location', 'footer_info')
        ->call('create')
        ->set('label', 'Politik')
        ->set('linkType', 'category')
        ->set('categoryId', (string) $category->id)
        ->set('url', 'https://ignored.example')
        ->call('save')
        ->assertHasNoErrors();

    expect(Menu::sole())
        ->location->toBe(MenuLocation::FooterInfo)
        ->category_id->toBe($category->id)
        ->url->toBeNull();
});

test('a URL link must be absolute or start with a slash', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('create')
        ->set('label', 'Jahat')
        ->set('linkType', 'url')
        ->set('url', 'javascript:alert(1)')
        ->call('save')
        ->assertHasErrors('url')
        ->assertSee('Tautan harus diawali https://, http://, atau /.');
});

test('a sub-menu parent must be a top-level item in the same location', function () {
    $otherLocation = Menu::factory()->create(['location' => 'topbar', 'parent_id' => null]);

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->set('location', 'main')
        ->call('create')
        ->set('label', 'Anak')
        ->set('linkType', 'url')
        ->set('url', '/news')
        ->set('parentId', (string) $otherLocation->id)
        ->call('save')
        ->assertHasErrors('parentId');

    expect(Menu::count())->toBe(1);
});

test('deleting a menu removes its sub-menus', function () {
    $parent = Menu::factory()->create(['location' => 'main', 'parent_id' => null]);
    Menu::factory()->create(['location' => 'main', 'parent_id' => $parent->id]);

    Livewire::actingAs($this->admin)->test(Index::class)->call('delete', $parent->id);

    expect(Menu::count())->toBe(0);
});
