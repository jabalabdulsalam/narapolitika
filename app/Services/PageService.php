<?php

namespace App\Services;

use App\DTOs\PageData;
use App\Enums\PageTemplate;
use App\Models\Page;
use DomainException;

class PageService
{
    /**
     * First URL segments taken by application routes; a static page must not shadow them.
     */
    public const RESERVED_SLUGS = [
        'news', 'category', 'tag', 'author', 'search', 'dashboard', 'login', 'logout',
        'forgot-password', 'reset-password', 'feed', 'sitemap-xml', 'news-sitemap-xml', 'robots-txt', 'llms-txt',
        'storage', 'build', 'livewire', 'up', 'api', 'daftar-kontributor',
    ];

    public function __construct(
        private ContentSanitizer $sanitizer,
        private SlugGenerator $slugs,
    ) {}

    public function findPublished(string $slug): ?Page
    {
        return Page::query()->where('is_published', true)->where('slug', $slug)->first();
    }

    /**
     * The published page that supplies the text for a special template (Redaksi or Kontak).
     */
    public function findPublishedByTemplate(PageTemplate $template): ?Page
    {
        return Page::query()->where('is_published', true)->where('template', $template)->oldest('id')->first();
    }

    public function create(PageData $data): Page
    {
        return Page::create([
            ...$this->attributes($data),
            'slug' => $this->slug($data),
        ]);
    }

    public function update(Page $page, PageData $data): Page
    {
        $page->update([
            ...$this->attributes($data),
            'slug' => $this->slug($data, $page->id),
        ]);

        return $page;
    }

    public function delete(Page $page): void
    {
        $page->delete();
    }

    private function slug(PageData $data, ?int $ignoreId = null): string
    {
        $slug = $this->slugs->unique(Page::class, $data->slug ?? $data->title, $ignoreId, 'halaman');

        if (in_array($slug, self::RESERVED_SLUGS, true)) {
            throw new DomainException("Slug \"{$slug}\" sudah dipakai oleh sistem. Gunakan slug lain.");
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(PageData $data): array
    {
        return [
            'title' => $data->title,
            'content' => $this->sanitizer->sanitize($data->content),
            'template' => $data->template,
            'is_published' => $data->isPublished,
            'meta_title' => $data->metaTitle,
            'meta_description' => $data->metaDescription,
        ];
    }
}
