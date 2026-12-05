<?php

use App\Livewire\Dashboard\Messages\Index;
use App\Models\ContactMessage;
use App\Models\User;
use Livewire\Livewire;

test('opening a message marks it as read and escapes its content', function () {
    $message = ContactMessage::factory()->create([
        'read_at' => null,
        'message' => '<script>alert("x")</script>Halo redaksi',
    ]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(Index::class)
        ->call('open', $message->id)
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert("x")</script>', false);

    expect($message->fresh()->read_at)->not->toBeNull();
});

test('admins can delete a message', function () {
    $message = ContactMessage::factory()->create();

    Livewire::actingAs(User::factory()->admin()->create())->test(Index::class)->call('delete', $message->id);

    expect(ContactMessage::count())->toBe(0);
});
