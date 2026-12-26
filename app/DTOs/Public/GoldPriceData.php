<?php

namespace App\DTOs\Public;

final readonly class GoldPriceData
{
    /**
     * @param  array<string, list<float>>  $history  Range label => price per mayam, oldest first.
     */
    public function __construct(
        public int $pricePerMayam,
        public int $pricePerGram,
        public float $dayChangePercent,
        public int $monthChange,
        public float $monthChangePercent,
        public string $date,
        public array $history,
    ) {}
}
