<?php

namespace App\DTOs;

use App\Enums\PageTemplate;

final readonly class PageData
{
    public function __construct(
        public string $title,
        public string $content,
        public PageTemplate $template,
        public bool $isPublished,
        public ?string $slug = null,
        public ?string $metaTitle = null,
        public ?string $metaDescription = null,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            title: $d['title'],
            content: $d['content'] ?? '',
            template: PageTemplate::from($d['template']),
            isPublished: (bool) $d['is_published'],
            slug: filled($d['slug'] ?? null) ? $d['slug'] : null,
            metaTitle: filled($d['meta_title'] ?? null) ? $d['meta_title'] : null,
            metaDescription: filled($d['meta_description'] ?? null) ? $d['meta_description'] : null,
        );
    }
}
