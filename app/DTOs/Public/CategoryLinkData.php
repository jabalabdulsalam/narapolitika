<?php

namespace App\DTOs\Public;

use App\Models\Category;

final readonly class CategoryLinkData
{
    public function __construct(
        public string $name,
        public string $url,
        public ?string $color,
    ) {}

    public static function fromModel(Category $category): self
    {
        return new self(
            name: $category->name,
            url: route('categories.show', $category->slug, absolute: false),
            color: $category->color,
        );
    }
}
