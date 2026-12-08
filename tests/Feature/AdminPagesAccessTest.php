<?php

use App\Models\Page;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

dataset('admin pages', [
    'pages' => fn () => route('dashboard.pages.index'),
    'create page' => fn () => route('dashboard.pages.create'),
    'edit page' => fn () => route('dashboard.pages.edit', Page::factory()->create()),
    'editorial' => fn () => route('dashboard.editorial.index'),
    'homepage' => fn () => route('dashboard.homepage.index'),
    'menus' => fn () => route('dashboard.menus.index'),
    'ads' => fn () => route('dashboard.ads.index'),
    'messages' => fn () => route('dashboard.messages.index'),
    'users' => fn () => route('dashboard.users.index'),
    'appearance' => fn () => route('dashboard.appearance'),
    'settings' => fn () => route('dashboard.settings'),
]);

test('admins can open every admin page', function (string $url) {
    fakeSeededMedia();
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
})->with('admin pages');

test('authors are forbidden from every admin page', function (string $url) {
    $this->actingAs(User::factory()->reporter()->create())->get($url)->assertForbidden();
})->with('admin pages');

test('every user can open their profile and the overview', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->actingAs($user)->get(route('dashboard.profile'))->assertOk();
    $this->actingAs($user)->get(route('dashboard.index'))->assertOk();
})->with(['admin', 'reporter']);
