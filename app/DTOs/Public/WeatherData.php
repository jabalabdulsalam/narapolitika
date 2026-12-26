<?php

namespace App\DTOs\Public;

final readonly class WeatherData
{
    /**
     * @param  list<array{time: string, temperature: int, description: string, iconUrl: string}>  $upcoming
     */
    public function __construct(
        public string $location,
        public string $time,
        public int $temperature,
        public string $description,
        public string $iconUrl,
        public array $upcoming,
    ) {}
}
