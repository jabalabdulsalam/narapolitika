<?php

namespace App\DTOs\Public;

use App\Models\Ad;

final readonly class AdSlotData
{
    public function __construct(
        public string $name,
        public ?string $html,
        public ?string $imageUrl,
        public ?string $targetUrl,
    ) {}

    public static function fromModel(Ad $ad): self
    {
        return new self(
            name: $ad->name,
            html: $ad->html_code,
            imageUrl: $ad->html_code ? null : $ad->media?->url(),
            targetUrl: $ad->target_url,
        );
    }
}
