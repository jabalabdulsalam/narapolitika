<?php

namespace App\Livewire\Dashboard\Magazines;

use App\Models\MagazineIssue;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('E-Tabloid')]
class Index extends Component
{
    public function mount(): void
    {
        Gate::authorize('manage-magazine');
    }

    /**
     * @return Collection<int, MagazineIssue>
     */
    #[Computed]
    public function issues(): Collection
    {
        return MagazineIssue::query()->withCount('articles')->orderByDesc('week_start')->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.magazines.index');
    }
}
