<?php

namespace App\Livewire\Dashboard\Headlines;

use App\Models\Article;
use App\Services\HeadlineService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Headline')]
class Index extends Component
{
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('manage-headlines');
    }

    public function add(int $id, HeadlineService $headlines): void
    {
        Gate::authorize('manage-headlines');

        try {
            $headlines->add(Article::findOrFail($id));
        } catch (DomainException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->dispatch('toast', message: 'Artikel ditambahkan ke headline.', type: 'success');
    }

    public function remove(int $id, HeadlineService $headlines): void
    {
        Gate::authorize('manage-headlines');

        $headlines->remove(Article::findOrFail($id));
    }

    public function move(int $id, int $direction, HeadlineService $headlines): void
    {
        Gate::authorize('manage-headlines');

        $headlines->move(Article::findOrFail($id), $direction);
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function headlines(): Collection
    {
        return app(HeadlineService::class)->current()->load(['category:id,name', 'featuredMedia']);
    }

    /**
     * Recently published articles that can still be added to the slider.
     *
     * @return Collection<int, Article>
     */
    #[Computed]
    public function candidates(): Collection
    {
        return Article::query()
            ->published()
            ->where('is_headline', false)
            ->when($this->search !== '', fn ($query) => $query->where('title', 'like', '%'.$this->search.'%'))
            ->with('category:id,name')
            ->latest('published_at')
            ->limit(20)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.headlines.index', [
            'max' => HeadlineService::MAX_HEADLINES,
        ]);
    }
}
