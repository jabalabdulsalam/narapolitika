<?php

namespace App\Livewire\Dashboard;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Services\DashboardStatisticsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Ringkasan')]
class Index extends Component
{
    public const RANGES = [7, 30, 90];

    #[Url(as: 'rentang')]
    public int $days = 30;

    public function isSiteWide(): bool
    {
        return Gate::allows('view-all-statistics');
    }

    /**
     * @return array{published: int, pending: int, scheduled: int, draft: int, views: int}
     */
    #[Computed]
    public function stats(): array
    {
        return $this->statistics()->statusCounts($this->authorScope());
    }

    /**
     * Current-period daily series and KPI totals with the change against the previous period.
     *
     * @return array{dates: list<string>, readers: list<int>, visitors: list<int>, kpis: array<string, array{current: int, previous: int, change: ?float}>}
     */
    #[Computed]
    public function trend(): array
    {
        $days = $this->range();
        $series = $this->statistics()->dailySeries($this->authorScope(), $days);

        $kpi = function (array $values) use ($days): array {
            $previous = array_sum(array_slice($values, 0, $days));
            $current = array_sum(array_slice($values, $days));

            return [
                'current' => $current,
                'previous' => $previous,
                'change' => $previous > 0 ? ($current - $previous) / $previous * 100 : null,
            ];
        };

        $since = CarbonImmutable::today()->subDays($days - 1);
        $published = $this->statistics()->publishedSince($this->authorScope(), $since);
        $publishedBefore = $this->statistics()->publishedSince($this->authorScope(), $since->subDays($days)) - $published;

        return [
            'dates' => array_slice($series['dates'], $days),
            'readers' => array_slice($series['readers'], $days),
            'visitors' => array_slice($series['visitors'], $days),
            'kpis' => [
                'visitors' => $kpi($series['visitors']),
                'page_views' => $kpi($series['page_views']),
                'readers' => $kpi($series['readers']),
                'published' => [
                    'current' => $published,
                    'previous' => $publishedBefore,
                    'change' => $publishedBefore > 0 ? ($published - $publishedBefore) / $publishedBefore * 100 : null,
                ],
            ],
        ];
    }

    /**
     * @return array<string, Collection<int, Article>>
     */
    #[Computed]
    public function popular(): array
    {
        $today = CarbonImmutable::today();

        return [
            'week' => $this->statistics()->popularArticles($this->authorScope(), $today->subDays(6)),
            'month' => $this->statistics()->popularArticles($this->authorScope(), $today->subDays(29)),
            'all' => $this->statistics()->popularArticles($this->authorScope(), null),
        ];
    }

    #[Computed]
    public function topCategories(): Collection
    {
        return $this->statistics()->topCategories($this->authorScope(), $this->since());
    }

    #[Computed]
    public function topAuthors(): Collection
    {
        return $this->isSiteWide() ? $this->statistics()->topAuthors($this->since()) : collect();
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
        return Article::query()
            ->when($this->authorScope(), fn (Builder $query, int $authorId) => $query->where('author_id', $authorId))
            ->with('author:id,name')
            ->latest('updated_at')
            ->limit(5)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.index');
    }

    private function range(): int
    {
        return in_array($this->days, self::RANGES, true) ? $this->days : 30;
    }

    private function since(): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays($this->range() - 1);
    }

    private function authorScope(): ?int
    {
        return $this->isSiteWide() ? null : auth()->id();
    }

    private function statistics(): DashboardStatisticsService
    {
        return app(DashboardStatisticsService::class);
    }
}
