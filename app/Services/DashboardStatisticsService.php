<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleView;
use App\Models\DailyVisit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/**
 * Read-only dashboard figures. A null $authorId means site-wide.
 */
class DashboardStatisticsService
{
    /**
     * @return array{published: int, pending: int, scheduled: int, draft: int, views: int}
     */
    public function statusCounts(?int $authorId): array
    {
        $counts = $this->articles($authorId)
            ->toBase()
            ->selectRaw('status, count(*) as total, coalesce(sum(views_count), 0) as views')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $count = fn (ArticleStatus $status): int => (int) ($counts[$status->value]->total ?? 0);

        return [
            'published' => $count(ArticleStatus::Published),
            'pending' => $count(ArticleStatus::Pending),
            'scheduled' => $count(ArticleStatus::Scheduled),
            'draft' => $count(ArticleStatus::Draft) + $count(ArticleStatus::Rejected),
            'views' => (int) $counts->sum('views'),
        ];
    }

    /**
     * Daily totals for the last $days days plus the $days before them, oldest first, zero-filled.
     *
     * @return array{dates: list<string>, readers: list<int>, visitors: list<int>, page_views: list<int>}
     */
    public function dailySeries(?int $authorId, int $days): array
    {
        $start = CarbonImmutable::today()->subDays($days * 2 - 1);

        $readers = $this->views($authorId, $start)
            ->groupBy('article_views.date')
            ->selectRaw('article_views.date as day, sum(article_views.count) as total')
            ->pluck('total', 'day');

        $visits = $authorId === null
            ? DailyVisit::query()->where('date', '>=', $start->toDateString())->get()->keyBy(fn (DailyVisit $visit) => $visit->date->toDateString())
            : collect();

        $series = ['dates' => [], 'readers' => [], 'visitors' => [], 'page_views' => []];

        for ($day = $start; $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $key = $day->toDateString();
            $series['dates'][] = $key;
            $series['readers'][] = (int) ($readers[$key] ?? 0);
            $series['visitors'][] = $visits[$key]->visitors ?? 0;
            $series['page_views'][] = $visits[$key]->page_views ?? 0;
        }

        return $series;
    }

    public function publishedSince(?int $authorId, CarbonImmutable $since): int
    {
        return $this->articles($authorId)
            ->where('status', ArticleStatus::Published)
            ->where('published_at', '>=', $since)
            ->count();
    }

    /**
     * Most-read published articles, by reads since $since or all-time when null.
     *
     * @return Collection<int, Article>
     */
    public function popularArticles(?int $authorId, ?CarbonImmutable $since, int $limit = 5): Collection
    {
        $query = $this->articles($authorId)
            ->where('status', ArticleStatus::Published)
            ->with('category:id,name')
            ->select('articles.*');

        if ($since === null) {
            return $query->selectRaw('views_count as total_reads')->orderByDesc('views_count')->limit($limit)->get();
        }

        return $query
            ->joinSub(
                ArticleView::query()->where('date', '>=', $since->toDateString())->groupBy('article_id')->selectRaw('article_id, sum(count) as total_reads'),
                'period_views',
                'period_views.article_id',
                'articles.id',
            )
            ->addSelect('period_views.total_reads')
            ->orderByDesc('total_reads')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, object{name: string, total_reads: int}>
     */
    public function topCategories(?int $authorId, CarbonImmutable $since, int $limit = 5): Collection
    {
        return $this->views($authorId, $since)
            ->join('categories', 'categories.id', '=', 'articles.category_id')
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('categories.name, sum(article_views.count) as total_reads')
            ->orderByDesc('total_reads')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, object{name: string, total_reads: int, articles: int}>
     */
    public function topAuthors(CarbonImmutable $since, int $limit = 5): Collection
    {
        return $this->views(null, $since)
            ->join('users', 'users.id', '=', 'articles.author_id')
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.name, sum(article_views.count) as total_reads, count(distinct articles.id) as articles')
            ->orderByDesc('total_reads')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Builder<Article>
     */
    private function articles(?int $authorId): Builder
    {
        return Article::query()->when($authorId, fn (Builder $query) => $query->where('author_id', $authorId));
    }

    private function views(?int $authorId, CarbonImmutable $since): QueryBuilder
    {
        return ArticleView::query()
            ->toBase()
            ->join('articles', 'articles.id', '=', 'article_views.article_id')
            ->whereNull('articles.deleted_at')
            ->where('article_views.date', '>=', $since->toDateString())
            ->when($authorId, fn ($query) => $query->where('articles.author_id', $authorId));
    }
}
