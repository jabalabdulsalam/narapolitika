<?php

namespace App\DTOs\Public;

final readonly class CurrencyRateData
{
    /**
     * @param  list<float>  $history  Rupiah per unit, oldest first.
     */
    public function __construct(
        public string $code,
        public float $rate,
        public float $changePercent,
        public array $history,
    ) {}
}
