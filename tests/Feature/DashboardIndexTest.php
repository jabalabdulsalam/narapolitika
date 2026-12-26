<?php

use App\Livewire\Dashboard\Index;
use App\Models\User;

test('dashboard renders the livewire index component without inertia', function () {
    $user = User::factory()->create(['name' => 'Rina Wartawan']);

    $this->actingAs($user)
        ->get(route('dashboard.index'))
        ->assertOk()
        ->assertSeeLivewire(Index::class)
        ->assertSee('Ringkasan redaksi')
        ->assertSee('Rina Wartawan')
        ->assertDontSee('data-page="app"', false);
});
