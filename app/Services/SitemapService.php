<?php

namespace App\Services;

use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * XML sitemaps, the Google News sitemap, the RSS feed, and robots.txt.
 */
class SitemapService
{
    public const MAX_SITEMAP_URLS = 50000;

    public const NEWS_DAYS = 2;

    public const MAX_NEWS_URLS = 1000;

    public const FEED_ITEMS = 20;

    public function __construct(
        private PublicCacheService $cache,
        private PublicLayoutService $layout,
    ) {}

    public function sitemap(): string
    {
        return $this->cache->remember('sitemap', function (): string {
            $articles = Article::query()
                ->published()
                ->latest('published_at')
                ->limit(self::MAX_SITEMAP_URLS)
                ->get(['id', 'slug', 'published_at', 'updated_at']);

            $urls = [
                ['loc' => route('home'), 'lastmod' => $articles->first()?->published_at],
                ['loc' => route('articles.index'), 'lastmod' => $articles->first()?->published_at],
                ...Category::query()->active()->orderBy('sort_order')->get(['slug', 'updated_at'])
                    ->map(fn (Category $category): array => ['loc' => route('categories.show', $category->slug), 'lastmod' => null]),
                ...Page::query()->where('is_published', true)->get(['slug', 'template', 'updated_at'])
                    ->map(fn (Page $page): array => ['loc' => $this->pageUrl($page), 'lastmod' => $page->updated_at]),
                ...User::query()->whereHas('articles', fn (Builder $query) => $query->published())->get(['username'])
                    ->map(fn (User $user): array => ['loc' => route('authors.show', $user->username), 'lastmod' => null]),
                ...$articles->map(fn (Article $article): array => [
                    'loc' => route('articles.show', $article->slug),
                    'lastmod' => $article->updated_at->max($article->published_at),
                ]),
            ];

            return $this->xml('feeds.sitemap', ['urls' => array_slice($urls, 0, self::MAX_SITEMAP_URLS)]);
        });
    }

    /**
     * Articles from the last two days, as Google News expects.
     */
    public function newsSitemap(): string
    {
        return $this->cache->remember('news-sitemap', fn (): string => $this->xml('feeds.news-sitemap', [
            'siteName' => $this->layout->site()->name,
            'articles' => Article::query()
                ->published()
                ->where('published_at', '>=', now()->subDays(self::NEWS_DAYS))
                ->latest('published_at')
                ->limit(self::MAX_NEWS_URLS)
                ->get(['id', 'slug', 'title', 'published_at']),
        ]));
    }

    public function feed(): string
    {
        return $this->cache->remember('feed', fn (): string => $this->xml('feeds.rss', [
            'site' => $this->layout->site(),
            'articles' => Article::query()
                ->published()
                ->with(['category', 'author'])
                ->latest('published_at')
                ->limit(self::FEED_ITEMS)
                ->get(),
        ]));
    }

    public function robots(): string
    {
        return implode("\n", [
            'User-agent: *',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /search',
            '',
            'Sitemap: '.route('sitemap'),
            'Sitemap: '.route('news-sitemap'),
            '',
        ]);
    }

    /**
     * The XML declaration is added here because `?>` inside a Blade view would end the compiled PHP block.
     *
     * @param  array<string, mixed>  $data
     */
    private function xml(string $view, array $data): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'."\n".view($view, $data)->render();
    }

    private function pageUrl(Page $page): string
    {
        return match ($page->template) {
            PageTemplate::Redaksi => route('pages.redaksi'),
            PageTemplate::Contact => route('pages.contact'),
            PageTemplate::Default => route('pages.show', $page->slug),
        };
    }
}
