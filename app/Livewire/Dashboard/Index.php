<?php

namespace App\Livewire\Dashboard;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Ringkasan')]
class Index extends Component
{
    public function render(): View
    {
        return view('livewire.dashboard.index');
    }
}
