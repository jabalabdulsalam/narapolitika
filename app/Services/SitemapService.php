<?php

namespace App\Services;

use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * XML sitemaps, the Google News sitemap, the RSS feed, and robots.txt.
 */
class SitemapService
{
    public const MAX_SITEMAP_URLS = 50000;

    public const NEWS_DAYS = 2;

    public const MAX_NEWS_URLS = 1000;

    public const FEED_ITEMS = 20;

    public const LLMS_LATEST_ITEMS = 20;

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

    /**
     * Markdown overview for AI answer engines, following the llms.txt proposal.
     */
    public function llms(): string
    {
        return $this->cache->remember('llms', function (): string {
            $site = $this->layout->site();
            $line = fn (string $title, string $url, ?string $note = null): string => '- ['.$this->markdownText($title).']('.$url.')'
                .($note ? ': '.$this->markdownText(Str::limit(trim(html_entity_decode(strip_tags($note), ENT_QUOTES | ENT_HTML5)), 200)) : '');

            $categories = Category::query()->active()->whereNull('parent_id')->orderBy('sort_order')->get(['name', 'slug', 'description'])
                ->map(fn (Category $category): string => $line($category->name, route('categories.show', $category->slug), $category->description));
            $pages = Page::query()->where('is_published', true)->orderBy('title')->get(['title', 'slug', 'template'])
                ->map(fn (Page $page): string => $line($page->title, $this->pageUrl($page)));
            $articles = Article::query()->published()->latest('published_at')->limit(self::LLMS_LATEST_ITEMS)->get(['title', 'slug', 'excerpt'])
                ->map(fn (Article $article): string => $line($article->title, route('articles.show', $article->slug), $article->excerpt));

            return implode("\n", array_filter([
                '# '.$this->markdownText($site->name),
                '',
                '> '.$this->markdownText($site->tagline ?: "Portal berita {$site->name}."),
                '',
                'Situs berita berbahasa Indonesia. Setiap artikel mencantumkan penulis, tanggal terbit, dan kategori.',
                '',
                '## Kanal',
                ...$categories,
                '',
                '## Tentang dan kebijakan redaksi',
                ...$pages,
                '',
                '## Berita terbaru',
                ...$articles,
                '',
                '## Optional',
                $line('RSS', route('feed')),
                $line('Sitemap', route('sitemap')),
                $line('Google News sitemap', route('news-sitemap')),
                '',
            ], fn (?string $item): bool => $item !== null));
        });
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

    private function markdownText(string $text): string
    {
        return str_replace(['[', ']', "\n", "\r"], ['(', ')', ' ', ' '], $text);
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
