<?php

namespace App\Livewire\Dashboard;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Ringkasan')]
class Index extends Component
{
    /**
     * Article counts per status plus total views, scoped to the user unless they may see everything.
     *
     * @return array{published: int, pending: int, scheduled: int, draft: int, views: int}
     */
    #[Computed]
    public function stats(): array
    {
        $counts = $this->articles()
            ->toBase()
            ->selectRaw('status, count(*) as total, coalesce(sum(views_count), 0) as views')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return [
            'published' => (int) ($counts[ArticleStatus::Published->value]->total ?? 0),
            'pending' => (int) ($counts[ArticleStatus::Pending->value]->total ?? 0),
            'scheduled' => (int) ($counts[ArticleStatus::Scheduled->value]->total ?? 0),
            'draft' => (int) ($counts[ArticleStatus::Draft->value]->total ?? 0) + (int) ($counts[ArticleStatus::Rejected->value]->total ?? 0),
            'views' => (int) $counts->sum('views'),
        ];
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function reviewQueue(): Collection
    {
        if (! Gate::allows('review', Article::class)) {
            return collect();
        }

        return Article::query()
            ->where('status', ArticleStatus::Pending)
            ->with('author:id,name')
            ->oldest('updated_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function latest(): Collection
    {
        return $this->articles()->with('author:id,name')->latest('updated_at')->limit(5)->get();
    }

    /**
     * @return Collection<int, Article>
     */
    #[Computed]
    public function popular(): Collection
    {
        return $this->articles()
            ->where('status', ArticleStatus::Published)
            ->orderByDesc('views_count')
            ->limit(5)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.index');
    }

    /**
     * @return Builder<Article>
     */
    private function articles(): Builder
    {
        $user = auth()->user();

        return Article::query()->unless(Gate::allows('view-all-statistics'), fn (Builder $query) => $query->where('author_id', $user->id));
    }
}
