<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'active', 'role:admin'])
        ->get('/_test/admin-only', fn () => 'admin area');
});

test('guests are redirected to login from the dashboard', function () {
    $this->get(route('dashboard.index'))->assertRedirect(route('login'));
});

test('admins and authors can open the dashboard', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get(route('dashboard.index'))
        ->assertOk();
})->with(['admin', 'reporter']);

test('a deactivated user with an open session is logged out', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('dashboard.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authors are forbidden from admin only routes', function () {
    $this->actingAs(User::factory()->reporter()->create())
        ->get('/_test/admin-only')
        ->assertForbidden();
});

test('admins can open admin only routes', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/_test/admin-only')
        ->assertOk()
        ->assertSee('admin area');
});
