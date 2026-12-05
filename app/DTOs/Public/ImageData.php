<?php

namespace App\DTOs\Public;

use App\Models\Media;

final readonly class ImageData
{
    public function __construct(
        public string $alt,
        public string $large,
        public string $landscape,
        public string $square,
        public string $portrait,
    ) {}

    public static function fromMedia(?Media $media, string $fallbackAlt = ''): ?self
    {
        if (! $media) {
            return null;
        }

        return new self(
            alt: $media->alt ?: $fallbackAlt,
            large: $media->variantUrl('large'),
            landscape: $media->variantUrl('landscape'),
            square: $media->variantUrl('square'),
            portrait: $media->variantUrl('portrait'),
        );
    }
}
