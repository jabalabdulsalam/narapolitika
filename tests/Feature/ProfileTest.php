<?php

use App\Livewire\Dashboard\Profile\Index;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('users can update their profile with their own avatar', function () {
    $author = User::factory()->reporter()->create();
    $avatar = Media::factory()->for($author)->create();

    Livewire::actingAs($author)
        ->test(Index::class)
        ->set('name', 'Rina Wartawan')
        ->set('position', 'Reporter')
        ->set('bio', 'Meliput politik daerah.')
        ->set('avatarId', $avatar->id)
        ->set('socials.x', 'https://x.com/rina')
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($author->fresh())
        ->name->toBe('Rina Wartawan')
        ->avatar_id->toBe($avatar->id)
        ->socials->toBe(['x' => 'https://x.com/rina']);
});

test('authors cannot use another user\'s media as their avatar', function () {
    $author = User::factory()->reporter()->create();

    Livewire::actingAs($author)
        ->test(Index::class)
        ->set('avatarId', Media::factory()->create()->id)
        ->call('saveProfile')
        ->assertHasErrors(['avatarId' => 'exists']);
});

test('changing the password requires the current password', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('currentPassword', 'salah')
        ->set('password', 'kata-sandi-baru-123')
        ->set('passwordConfirmation', 'kata-sandi-baru-123')
        ->call('updatePassword')
        ->assertHasErrors(['currentPassword' => 'current_password']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('currentPassword', 'password')
        ->set('password', 'kata-sandi-baru-123')
        ->set('passwordConfirmation', 'kata-sandi-baru-123')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('kata-sandi-baru-123', $user->fresh()->password))->toBeTrue();
});
