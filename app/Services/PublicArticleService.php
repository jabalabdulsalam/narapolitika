<?php

namespace App\Services;

use App\DTOs\Public\ArticleCardData;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only queries for articles visible on the public site.
 */
class PublicArticleService
{
    public const TRENDING_DAYS = 7;

    /**
     * @return Builder<Article>
     */
    public function query(): Builder
    {
        return Article::query()->published()->with(['category', 'featuredMedia']);
    }

    /**
     * Slider headlines in admin order; falls back to the latest articles when none are chosen.
     *
     * @return list<ArticleCardData>
     */
    public function headlines(int $limit = HeadlineService::MAX_HEADLINES): array
    {
        $headlines = $this->query()->where('is_headline', true)->orderBy('headline_order')->limit($limit)->get();

        if ($headlines->isEmpty()) {
            $headlines = $this->query()->latest('published_at')->limit($limit)->get();
        }

        return $this->cards($headlines);
    }

    /**
     * @param  list<int>  $excludeIds
     * @return list<ArticleCardData>
     */
    public function latest(int $limit, array $excludeIds = []): array
    {
        return $this->cards(
            $this->query()->whereKeyNot($excludeIds)->latest('published_at')->limit($limit)->get()
        );
    }

    /**
     * Most-read articles over the last days, topped up with the all-time most-read when there is too little view data.
     *
     * @param  list<int>|null  $categoryIds
     * @return list<ArticleCardData>
     */
    public function trending(int $limit, ?array $categoryIds = null): array
    {
        $scoped = fn (Builder $query) => $categoryIds === null ? $query : $this->inCategories($query, $categoryIds);

        $recent = $scoped($this->query())
            ->withSum(['views as recent_views' => fn ($query) => $query->where('date', '>=', today()->subDays(self::TRENDING_DAYS - 1))], 'count')
            ->having('recent_views', '>', 0)
            ->orderByDesc('recent_views')
            ->limit($limit)
            ->get();

        if ($recent->count() < $limit) {
            $recent = $recent->concat(
                $scoped($this->query())
                    ->whereKeyNot($recent->modelKeys())
                    ->orderByDesc('views_count')
                    ->latest('published_at')
                    ->limit($limit - $recent->count())
                    ->get()
            );
        }

        return $this->cards($recent);
    }

    /**
     * Articles in a category, its sub-categories, or tagged with them as an additional category.
     *
     * @param  list<int>  $excludeIds
     * @return list<ArticleCardData>
     */
    public function inCategory(Category $category, int $limit, array $excludeIds = []): array
    {
        return $this->cards(
            $this->inCategories($this->query(), $this->categoryTreeIds($category))
                ->whereKeyNot($excludeIds)
                ->latest('published_at')
                ->limit($limit)
                ->get()
        );
    }

    /**
     * @return list<int>
     */
    public function categoryTreeIds(Category $category): array
    {
        return [$category->id, ...$category->children()->pluck('id')->all()];
    }

    /**
     * @param  Builder<Article>  $query
     * @param  list<int>  $categoryIds
     * @return Builder<Article>
     */
    private function inCategories(Builder $query, array $categoryIds): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->whereIn('category_id', $categoryIds)
            ->orWhereHas('categories', fn (Builder $query) => $query->whereKey($categoryIds)));
    }

    /**
     * @param  Collection<int, Article>  $articles
     * @return list<ArticleCardData>
     */
    private function cards(Collection $articles): array
    {
        return $articles->map(fn (Article $article): ArticleCardData => ArticleCardData::fromModel($article))->values()->all();
    }
}
