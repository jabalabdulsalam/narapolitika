<?php

namespace App\Livewire\Dashboard\Pages;

use App\Models\Page;
use App\Services\PageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Halaman')]
class Index extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Page::class);
    }

    public function delete(int $id, PageService $pages): void
    {
        $page = Page::findOrFail($id);
        $this->authorize('delete', $page);

        $pages->delete($page);

        $this->dispatch('toast', message: 'Halaman dihapus.', type: 'success');
    }

    /**
     * @return Collection<int, Page>
     */
    #[Computed]
    public function pages(): Collection
    {
        return Page::query()->orderBy('title')->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.pages.index');
    }
}
