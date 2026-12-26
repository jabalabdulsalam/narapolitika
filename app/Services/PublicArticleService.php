<?php

namespace App\Services;

use App\DTOs\Public\ArticleCardData;
use App\DTOs\Public\ArticleListData;
use App\DTOs\Public\TagLinkData;
use App\Models\Article;
use App\Models\Category;
use App\Models\SlugRedirect;
use App\Models\Tag;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Read-only queries for articles visible on the public site.
 */
class PublicArticleService
{
    public const TRENDING_DAYS = 7;

    public const PER_PAGE = 20;

    public const RELATED_COUNT = 8;

    public const POPULAR_TAG_DAYS = 30;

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
     * Tags used most by articles published in the last days; all-time use breaks ties and fills quiet periods.
     *
     * @return list<TagLinkData>
     */
    public function popularTags(int $limit): array
    {
        $published = fn (Builder $query) => $query->published();

        return Tag::query()
            ->whereHas('articles', $published)
            ->withCount([
                'articles as recent_count' => fn (Builder $query) => $published($query)->where('published_at', '>=', now()->subDays(self::POPULAR_TAG_DAYS)),
                'articles as total_count' => $published,
            ])
            ->orderByDesc('recent_count')
            ->orderByDesc('total_count')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Tag $tag): TagLinkData => TagLinkData::fromModel($tag))
            ->all();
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
     * The published article for a slug, loaded for the detail page.
     */
    public function findBySlug(string $slug): ?Article
    {
        return Article::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category.parent', 'tags', 'author.avatar', 'featuredMedia'])
            ->first();
    }

    /**
     * Current URL slug for an old slug, if the article is still published.
     */
    public function redirectSlugFor(string $oldSlug): ?string
    {
        return SlugRedirect::query()
            ->where('old_slug', $oldSlug)
            ->whereHas('article', fn (Builder $query) => $query->published())
            ->with('article:id,slug')
            ->first()
            ?->article
            ->slug;
    }

    /**
     * "Bacaan Lainnya": articles sharing a tag first, then from the same category.
     *
     * @param  list<int>  $excludeIds  Articles already linked in the body, e.g. "Baca Juga" blocks.
     * @return list<ArticleCardData>
     */
    public function related(Article $article, int $limit = self::RELATED_COUNT, array $excludeIds = []): array
    {
        $excluded = [$article->id, ...$excludeIds];

        $tagIds = $article->tags->modelKeys();

        $byTag = $tagIds === [] ? collect() : $this->query()
            ->whereKeyNot($excluded)
            ->whereHas('tags', fn (Builder $query) => $query->whereKey($tagIds))
            ->latest('published_at')
            ->limit($limit)
            ->get();

        $byCategory = $byTag->count() >= $limit ? collect() : $this->query()
            ->whereKeyNot([...$excluded, ...$byTag->pluck('id')->all()])
            ->where('category_id', $article->category_id)
            ->latest('published_at')
            ->limit($limit - $byTag->count())
            ->get();

        return $this->cards($byTag->concat($byCategory));
    }

    public function paginateCategory(Category $category, int $page): ArticleListData
    {
        return $this->paginate($this->inCategories($this->query(), $this->categoryTreeIds($category)), $page);
    }

    public function paginateTag(Tag $tag, int $page): ArticleListData
    {
        return $this->paginate($this->query()->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id)), $page);
    }

    public function paginateAuthor(User $author, int $page): ArticleListData
    {
        return $this->paginate($this->query()->where('author_id', $author->id), $page);
    }

    /**
     * Archive of all articles, optionally limited to one month.
     */
    public function paginateArchive(?CarbonInterface $month, int $page): ArticleListData
    {
        return $this->paginate(
            $this->query()->when($month, fn (Builder $query) => $query->whereBetween('published_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])),
            $page,
        );
    }

    /**
     * Months that have published articles, newest first, as Y-m strings.
     *
     * @return list<string>
     */
    public function archiveMonths(int $limit = 24): array
    {
        return Article::query()
            ->published()
            ->latest('published_at')
            ->pluck('published_at')
            ->map(fn (CarbonInterface $date): string => $date->format('Y-m'))
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @param  Builder<Article>  $query
     */
    public function paginate(Builder $query, int $page, int $perPage = self::PER_PAGE): ArticleListData
    {
        return ArticleListData::fromPaginator(
            $query->latest('published_at')->paginate($perPage, page: max(1, $page))->withQueryString()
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
