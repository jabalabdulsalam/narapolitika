<?php

use App\Livewire\Dashboard\Index;

test('dashboard renders the livewire index component without inertia', function () {
    $this->get(route('dashboard.index'))
        ->assertOk()
        ->assertSeeLivewire(Index::class)
        ->assertSee('Dasbor')
        ->assertDontSee('data-page', false);
});
