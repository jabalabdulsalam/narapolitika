<?php

use App\Enums\UserRole;
use App\Livewire\Dashboard\Users\Index;
use App\Models\Article;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admins can create an author account', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Budi Penulis')
        ->set('username', 'budi')
        ->set('email', 'budi@example.com')
        ->set('role', 'reporter')
        ->set('password', 'rahasia-sekali-123')
        ->call('save')
        ->assertHasNoErrors();

    $user = User::firstWhere('username', 'budi');

    expect($user->role)->toBe(UserRole::Reporter)
        ->and(Hash::check('rahasia-sekali-123', $user->password))->toBeTrue();
});

test('a new account needs a password and a unique email', function () {
    User::factory()->create(['email' => 'ada@example.com']);

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Ganda')
        ->set('username', 'ganda')
        ->set('email', 'ada@example.com')
        ->call('save')
        ->assertHasErrors(['email' => 'unique', 'password' => 'required']);
});

test('leaving the password empty when editing keeps the current one', function () {
    $user = User::factory()->reporter()->create();
    $hash = $user->password;

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('edit', $user->id)
        ->set('position', 'Fotografer')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->fresh())->position->toBe('Fotografer')->password->toBe($hash);
});

test('admins cannot demote or deactivate themselves', function (string $field, mixed $value) {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('edit', $this->admin->id)
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors('role');

    expect($this->admin->fresh())->role->toBe(UserRole::Admin)->is_active->toBeTrue();
})->with([
    'demote' => ['role', 'reporter'],
    'deactivate' => ['isActive', false],
]);

test('a user with articles cannot be deleted', function () {
    $author = User::factory()->reporter()->create();
    Article::factory()->for($author, 'author')->create();

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('delete', $author->id)
        ->assertDispatched('toast', type: 'error');

    expect($author->fresh())->not->toBeNull();
});

test('admins cannot delete their own account', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('delete', $this->admin->id)
        ->assertForbidden();
});

test('admins can delete a user who uploaded media, keeping the media', function () {
    $author = User::factory()->reporter()->create();
    $avatar = Media::factory()->create(['user_id' => $author->id]);
    $author->update(['avatar_id' => $avatar->id]);

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('delete', $author->id)
        ->assertDispatched('toast', type: 'success');

    expect($author->fresh())->toBeNull()
        ->and($avatar->fresh())->user_id->toBeNull();
});
