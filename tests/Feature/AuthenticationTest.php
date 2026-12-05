<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

test('guests can view the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSeeLivewire(Login::class);
});

test('authenticated users are redirected away from the login page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(route('dashboard.index'));
});

test('active users can log in with valid credentials', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard.index'));

    $this->assertAuthenticatedAs($user);
});

test('users cannot log in with a wrong password', function () {
    $user = User::factory()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

test('inactive users cannot log in even with valid credentials', function () {
    $user = User::factory()->inactive()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertSee('Akun Anda telah dinonaktifkan');

    $this->assertGuest();
});

test('login is rate limited after five failed attempts', function () {
    $user = User::factory()->create();

    $component = Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password');

    foreach (range(1, 5) as $attempt) {
        $component->call('login');
    }

    $component->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertSee('Terlalu banyak percobaan masuk');

    $this->assertGuest();
});

test('users can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('dropdown items submit their form when given type submit and stay plain buttons otherwise', function () {
    $this->blade('<x-ui.dropdown.item type="submit">Keluar</x-ui.dropdown.item>')
        ->assertSee('type="submit"', false)
        ->assertDontSee('type="button"', false);

    $this->blade('<x-ui.dropdown.item>Profil</x-ui.dropdown.item>')
        ->assertSee('type="button"', false);
});

test('there is no public registration route', function () {
    $this->get('/register')->assertNotFound();
});
