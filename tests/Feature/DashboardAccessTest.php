<?php

use App\Models\Article;
use App\Models\ContactMessage;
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

test('the sidebar counts pending reviews and unread messages for admins only', function () {
    Article::factory()->pending()->create();
    ContactMessage::factory()->count(2)->create(['read_at' => null]);
    ContactMessage::factory()->create(['read_at' => now()]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard.index'))
        ->assertSee('1 artikel dalam review redaksi')
        ->assertSee('2 pesan belum dibaca');

    $this->actingAs(User::factory()->reporter()->create())
        ->get(route('dashboard.index'))
        ->assertDontSee('dalam review redaksi</span>', false)
        ->assertDontSee('pesan belum dibaca');
});
