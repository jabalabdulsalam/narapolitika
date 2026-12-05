<?php

namespace App\DTOs;

use App\Enums\MenuLocation;

final readonly class MenuData
{
    public function __construct(
        public MenuLocation $location,
        public string $label,
        public ?int $parentId = null,
        public ?string $url = null,
        public ?int $categoryId = null,
        public ?int $pageId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            location: MenuLocation::from($d['location']),
            label: $d['label'],
            parentId: filled($d['parent_id'] ?? null) ? (int) $d['parent_id'] : null,
            url: filled($d['url'] ?? null) ? $d['url'] : null,
            categoryId: filled($d['category_id'] ?? null) ? (int) $d['category_id'] : null,
            pageId: filled($d['page_id'] ?? null) ? (int) $d['page_id'] : null,
        );
    }
}
