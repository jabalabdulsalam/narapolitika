<?php

namespace App\DTOs\Public;

use App\Models\Page;

final readonly class PageContentData
{
    public function __construct(
        public string $title,
        public string $content,
        public string $updatedLabel,
        public ?string $metaDescription,
    ) {}

    /**
     * The content is sanitized before it is stored.
     */
    public static function fromModel(Page $page): self
    {
        return new self(
            title: $page->title,
            content: $page->content,
            updatedLabel: $page->updated_at->translatedFormat('d F Y'),
            metaDescription: $page->meta_description,
        );
    }
}
