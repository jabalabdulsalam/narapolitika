<?php

namespace App\Livewire\Dashboard\Magazines;

use App\Models\Article;
use App\Models\MagazineIssue;
use App\Services\MagazineService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Edit majalah')]
class Edit extends Component
{
    public MagazineIssue $issue;

    #[Validate('required|string|max:255')]
    public string $title = '';

    public function mount(MagazineIssue $issue): void
    {
        Gate::authorize('manage-magazine');

        $this->issue = $issue;
        $this->title = $issue->title;
    }

    public function save(MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');
        $this->validate();

        $magazines->rename($this->issue, $this->title);

        $this->dispatch('toast', message: 'Judul disimpan.', type: 'success');
    }

    public function togglePublished(MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $publish = $this->issue->published_at === null;

        if ($publish && $this->issue->articles()->doesntExist()) {
            $this->dispatch('toast', message: 'Edisi tanpa artikel tidak bisa diterbitkan.', type: 'error');

            return;
        }

        $magazines->setPublished($this->issue, $publish);

        $this->dispatch('toast', message: $publish ? 'Edisi diterbitkan.' : 'Edisi dikembalikan ke draf.', type: 'success');
    }

    public function remove(int $id, MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $magazines->remove($this->issue, Article::findOrFail($id));
    }

    public function move(int $id, int $direction, MagazineService $magazines): void
    {
        Gate::authorize('manage-magazine');

        $magazines->move($this->issue, Article::findOrFail($id), $direction);
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function articles(): Collection
    {
        return $this->issue->articles()->with(['category:id,name', 'featuredMedia'])->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.magazines.edit');
    }
}
