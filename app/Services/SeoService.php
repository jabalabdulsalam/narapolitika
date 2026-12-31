<?php

namespace App\Services;

use App\DTOs\Public\MagazineIssueData;
use App\DTOs\Public\SeoData;
use App\DTOs\Public\SiteData;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Builds the title, meta tags, and JSON-LD for each public page.
 */
class SeoService
{
    public const DESCRIPTION_LENGTH = 160;

    private ?SiteData $site = null;

    /**
     * Seeded static pages that describe the newsroom's editorial standards.
     */
    public const ETHICS_PAGE_SLUG = 'kode-etik';

    public const PUBLISHING_PRINCIPLES_PAGE_SLUG = 'pedoman-media-siber';

    public function __construct(
        private PublicLayoutService $layout,
        private PublicCacheService $cache,
    ) {}

    public function home(): SeoData
    {
        $site = $this->site();

        return new SeoData(
            title: $site->tagline ? "{$site->name} - {$site->tagline}" : $site->name,
            description: $this->defaultDescription(),
            canonical: route('home'),
            siteName: $site->name,
            jsonLd: [
                $this->organization(),
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => $site->name,
                    'url' => route('home'),
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => route('search').'?q={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        );
    }

    /**
     * Expects `category.parent`, `author`, and `featuredMedia` to be eager loaded.
     */
    public function article(Article $article): SeoData
    {
        $url = route('articles.show', $article->slug);
        $image = $article->featuredMedia?->variantUrl('large');
        $description = $this->describe($article->meta_description ?: $article->excerpt ?: $article->content);
        $author = $article->author;

        $newsArticle = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'headline' => Str::limit($article->title, 110, ''),
            'description' => $description,
            'image' => $image ? [$image] : null,
            'datePublished' => $article->published_at->toIso8601String(),
            'dateModified' => $article->updated_at->max($article->published_at)->toIso8601String(),
            'articleSection' => $article->category?->name,
            'inLanguage' => 'id-ID',
            'keywords' => $article->relationLoaded('tags') && $article->tags->isNotEmpty() ? $article->tags->pluck('name')->implode(', ') : null,
            'wordCount' => $this->wordCount($article->content),
            'isAccessibleForFree' => true,
            'author' => $author ? [
                '@type' => 'Person',
                'name' => $author->name,
                'url' => route('authors.show', $author->username),
            ] : null,
            'publisher' => $this->organization(withContext: false),
        ]);

        $crumbs = array_values(array_filter([$article->category?->parent, $article->category]));

        return new SeoData(
            title: $this->title($article->meta_title ?: $article->title),
            description: $description,
            canonical: $url,
            siteName: $this->site()->name,
            type: 'article',
            image: $image,
            publishedTime: $article->published_at->toIso8601String(),
            modifiedTime: $article->updated_at->max($article->published_at)->toIso8601String(),
            jsonLd: [
                $newsArticle,
                $this->breadcrumbs([
                    ...array_map(fn (Category $category): array => [$category->name, route('categories.show', $category->slug)], $crumbs),
                    [$article->title, $url],
                ]),
            ],
        );
    }

    public function category(Category $category, int $page): SeoData
    {
        $crumbs = array_values(array_filter([$category->parent, $category]));

        return new SeoData(
            title: $this->title($category->name, $page),
            description: $this->describe($category->description ?: "Kumpulan berita {$category->name} terbaru dari {$this->site()->name}."),
            canonical: $this->paged(route('categories.show', $category->slug), $page),
            siteName: $this->site()->name,
            jsonLd: [
                $this->breadcrumbs(array_map(fn (Category $item): array => [$item->name, route('categories.show', $item->slug)], $crumbs)),
            ],
        );
    }

    public function tag(Tag $tag, int $page): SeoData
    {
        return new SeoData(
            title: $this->title("#{$tag->name}", $page),
            description: $this->describe("Kumpulan berita dengan tag {$tag->name} dari {$this->site()->name}."),
            canonical: $this->paged(route('tags.show', $tag->slug), $page),
            siteName: $this->site()->name,
        );
    }

    /**
     * Expects `avatar` to be eager loaded.
     */
    /**
     * Profiles without published articles are kept out of search results as thin pages.
     */
    public function author(User $author, int $page, int $articleCount): SeoData
    {
        $url = route('authors.show', $author->username);
        $avatar = $author->avatar?->variantUrl('square');

        return new SeoData(
            title: $this->title($author->name, $page),
            description: $this->describe($author->bio ?: "Berita dan tulisan {$author->name} di {$this->site()->name}."),
            canonical: $this->paged($url, $page),
            siteName: $this->site()->name,
            type: 'profile',
            robots: $articleCount === 0 ? 'noindex, follow' : null,
            image: $avatar,
            jsonLd: [array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Person',
                'name' => $author->name,
                'url' => $url,
                'image' => $avatar,
                'jobTitle' => $author->position,
                'description' => $author->bio,
                'sameAs' => array_values(array_filter((array) $author->socials)) ?: null,
            ])],
        );
    }

    public function archive(?string $monthLabel, int $page): SeoData
    {
        $name = $monthLabel ? "Kabar Terkini {$monthLabel}" : 'Kabar Terkini';

        return new SeoData(
            title: $this->title($name, $page),
            description: $this->describe("Arsip berita terbaru dari {$this->site()->name}."),
            canonical: $this->paged(route('articles.index'), $page),
            siteName: $this->site()->name,
            robots: $monthLabel ? 'noindex, follow' : null,
        );
    }

    /**
     * Search results are thin, duplicate content, so crawlers may follow but not index them.
     */
    public function search(string $query): SeoData
    {
        return new SeoData(
            title: $this->title($query !== '' ? "Hasil pencarian \"{$query}\"" : 'Pencarian'),
            description: $this->defaultDescription(),
            canonical: route('search'),
            siteName: $this->site()->name,
            robots: 'noindex, follow',
        );
    }

    /**
     * Static pages, including the Redaksi and Kontak templates at their own URLs.
     */
    public function page(?Page $page, string $fallbackTitle, string $url): SeoData
    {
        return new SeoData(
            title: $this->title($page?->meta_title ?: $page?->title ?: $fallbackTitle),
            description: $this->describe($page?->meta_description ?: ($page ? $page->content : '') ?: $this->defaultDescription()),
            canonical: $url,
            siteName: $this->site()->name,
        );
    }

    /**
     * Shares show the cover, or the lead article's photo while the issue has none.
     */
    public function magazineIssue(MagazineIssueData $issue, string $url): SeoData
    {
        $image = $issue->cover ?? ($issue->pages[0]['article']->image ?? null);

        return new SeoData(
            title: $this->title($issue->title),
            description: $this->describe("{$issue->title} dari {$this->site()->name}: ".count($issue->pages)." berita pilihan {$issue->period} dalam format tabloid digital."),
            canonical: $url,
            siteName: $this->site()->name,
            image: $image?->large,
        );
    }

    /**
     * Contributor registration pages; the follow-up pages after sign-up are not indexed.
     */
    public function contributor(string $title, string $url, bool $indexable = true): SeoData
    {
        return new SeoData(
            title: $this->title($title),
            description: $this->describe("Kirim opini Anda sebagai kontributor {$this->site()->name}."),
            canonical: $url,
            siteName: $this->site()->name,
            robots: $indexable ? null : 'noindex, follow',
        );
    }

    public function error(int $status): SeoData
    {
        $title = match ($status) {
            403 => 'Akses ditolak',
            404 => 'Halaman tidak ditemukan',
            503 => 'Sedang dalam perawatan',
            default => 'Terjadi kesalahan',
        };

        return new SeoData(
            title: $this->title($title),
            description: $this->defaultDescription(),
            canonical: url()->current(),
            siteName: $this->site()->name,
            robots: 'noindex',
        );
    }

    public function title(string $name, int $page = 1): string
    {
        $suffix = $page > 1 ? " - Halaman {$page}" : '';

        return "{$name}{$suffix} - {$this->site()->name}";
    }

    private function describe(string $text): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)) ?? '');

        return Str::limit($plain, self::DESCRIPTION_LENGTH - 3);
    }

    private function defaultDescription(): string
    {
        return $this->describe($this->site()->tagline ?: "Berita terkini dan terpercaya dari {$this->site()->name}.");
    }

    private function paged(string $url, int $page): string
    {
        return $page > 1 ? "{$url}?page={$page}" : $url;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $items  Name and URL, after the home page.
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $items): array
    {
        $items = [['Beranda', route('home')], ...$items];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item[0],
                'item' => $item[1],
            ], $items, array_keys($items)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function organization(bool $withContext = true): array
    {
        $site = $this->site();

        return array_filter([
            '@context' => $withContext ? 'https://schema.org' : null,
            '@type' => 'Organization',
            'name' => $site->name,
            'url' => route('home'),
            'logo' => $site->logoUrl ? ['@type' => 'ImageObject', 'url' => $site->logoUrl] : null,
            'sameAs' => array_values(array_filter($site->socials)) ?: null,
            ...$this->policyPages(),
        ]);
    }

    /**
     * Links to the published ethics and cyber-media guideline pages, which AI answer engines read as trust signals.
     *
     * @return array<string, string>
     */
    private function policyPages(): array
    {
        return $this->cache->remember('seo:policy-pages', function (): array {
            $slugs = Page::query()
                ->where('is_published', true)
                ->whereIn('slug', [self::ETHICS_PAGE_SLUG, self::PUBLISHING_PRINCIPLES_PAGE_SLUG])
                ->pluck('slug')
                ->all();

            return array_filter([
                'ethicsPolicy' => in_array(self::ETHICS_PAGE_SLUG, $slugs, true) ? route('pages.show', self::ETHICS_PAGE_SLUG) : null,
                'publishingPrinciples' => in_array(self::PUBLISHING_PRINCIPLES_PAGE_SLUG, $slugs, true) ? route('pages.show', self::PUBLISHING_PRINCIPLES_PAGE_SLUG) : null,
            ]);
        });
    }

    private function wordCount(string $html): int
    {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        return $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);
    }

    private function site(): SiteData
    {
        return $this->site ??= $this->layout->site();
    }
}
