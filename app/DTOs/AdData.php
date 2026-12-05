<?php

namespace App\DTOs;

use App\Enums\AdPosition;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final readonly class AdData
{
    public function __construct(
        public string $name,
        public AdPosition $position,
        public ?int $mediaId = null,
        public ?string $targetUrl = null,
        public ?string $htmlCode = null,
        public ?CarbonInterface $startsAt = null,
        public ?CarbonInterface $endsAt = null,
        public bool $isActive = true,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            position: AdPosition::from($d['position']),
            mediaId: filled($d['media_id'] ?? null) ? (int) $d['media_id'] : null,
            targetUrl: filled($d['target_url'] ?? null) ? $d['target_url'] : null,
            htmlCode: filled($d['html_code'] ?? null) ? $d['html_code'] : null,
            startsAt: filled($d['starts_at'] ?? null) ? Carbon::parse($d['starts_at']) : null,
            endsAt: filled($d['ends_at'] ?? null) ? Carbon::parse($d['ends_at']) : null,
            isActive: (bool) ($d['is_active'] ?? true),
        );
    }
}
