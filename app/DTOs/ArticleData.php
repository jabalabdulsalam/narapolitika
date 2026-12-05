<?php

namespace App\DTOs;

final readonly class ArticleData
{
    /**
     * @param  list<int>  $additionalCategoryIds
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $title,
        public string $content,
        public int $categoryId,
        public ?string $slug = null,
        public array $additionalCategoryIds = [],
        public array $tags = [],
        public ?string $excerpt = null,
        public ?int $featuredMediaId = null,
        public ?string $imageCaption = null,
        public ?string $imageCredit = null,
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
            categoryId: (int) $d['category_id'],
            slug: filled($d['slug'] ?? null) ? $d['slug'] : null,
            additionalCategoryIds: array_values(array_map('intval', $d['additional_category_ids'] ?? [])),
            tags: array_values($d['tags'] ?? []),
            excerpt: filled($d['excerpt'] ?? null) ? $d['excerpt'] : null,
            featuredMediaId: filled($d['featured_media_id'] ?? null) ? (int) $d['featured_media_id'] : null,
            imageCaption: filled($d['image_caption'] ?? null) ? $d['image_caption'] : null,
            imageCredit: filled($d['image_credit'] ?? null) ? $d['image_credit'] : null,
            metaTitle: filled($d['meta_title'] ?? null) ? $d['meta_title'] : null,
            metaDescription: filled($d['meta_description'] ?? null) ? $d['meta_description'] : null,
        );
    }
}
