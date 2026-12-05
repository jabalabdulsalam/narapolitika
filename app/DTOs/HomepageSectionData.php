<?php

namespace App\DTOs;

use App\Enums\SectionLayout;

final readonly class HomepageSectionData
{
    public function __construct(
        public string $title,
        public int $categoryId,
        public SectionLayout $layout,
        public int $itemLimit,
        public bool $isActive = true,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            title: $d['title'],
            categoryId: (int) $d['category_id'],
            layout: SectionLayout::from($d['layout']),
            itemLimit: (int) $d['item_limit'],
            isActive: (bool) ($d['is_active'] ?? true),
        );
    }
}
