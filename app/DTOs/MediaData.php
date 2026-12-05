<?php

namespace App\DTOs;

final readonly class MediaData
{
    public function __construct(
        public ?string $alt = null,
        public ?string $credit = null,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            alt: filled($d['alt'] ?? null) ? $d['alt'] : null,
            credit: filled($d['credit'] ?? null) ? $d['credit'] : null,
        );
    }
}
