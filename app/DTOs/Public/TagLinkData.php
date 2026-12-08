<?php

namespace App\DTOs\Public;

use App\Models\Tag;

final readonly class TagLinkData
{
    public function __construct(
        public string $name,
        public string $url,
    ) {}

    public static function fromModel(Tag $tag): self
    {
        return new self(name: $tag->name, url: route('tags.show', $tag->slug, absolute: false));
    }
}
