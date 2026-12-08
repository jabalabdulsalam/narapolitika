<?php

namespace App\DTOs;

final readonly class CategoryData
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?int $parentId = null,
        public ?string $description = null,
        public ?string $color = null,
        public bool $isActive = true,
        public bool $isOpenToContributors = false,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            slug: filled($d['slug'] ?? null) ? $d['slug'] : null,
            parentId: filled($d['parent_id'] ?? null) ? (int) $d['parent_id'] : null,
            description: filled($d['description'] ?? null) ? $d['description'] : null,
            color: filled($d['color'] ?? null) ? $d['color'] : null,
            isActive: (bool) ($d['is_active'] ?? true),
            isOpenToContributors: (bool) ($d['is_open_to_contributors'] ?? false),
        );
    }
}
