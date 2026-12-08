<?php

use App\Livewire\Dashboard\Tags\Index;
use App\Models\Tag;
use App\Models\User;
use Livewire\Livewire;

test('authors cannot open the tag page', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.tags.index'))
        ->assertForbidden();
});

test('admins can create and rename tags', function () {
    $component = Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Pilkada Aceh')
        ->call('save')
        ->assertHasNoErrors();

    $tag = Tag::sole();
    expect($tag->slug)->toBe('pilkada-aceh');

    $component->call('edit', $tag->id)->set('name', 'Pilkada')->set('slug', '')->call('save');

    expect($tag->fresh())->name->toBe('Pilkada')->slug->toBe('pilkada');
});

test('a tag name that already exists is rejected', function () {
    Tag::factory()->create(['name' => 'Ekonomi', 'slug' => 'ekonomi']);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('create')
        ->set('name', 'ekonomi')
        ->call('save')
        ->assertHasErrors(['name'])
        ->assertSee('Tag dengan nama ini sudah ada.');

    expect(Tag::count())->toBe(1);
});
