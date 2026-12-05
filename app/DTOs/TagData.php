<?php

namespace App\DTOs;

final readonly class TagData
{
    public function __construct(
        public string $name,
        public ?string $slug = null,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            slug: filled($d['slug'] ?? null) ? $d['slug'] : null,
        );
    }
}
