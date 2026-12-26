<?php

namespace App\DTOs\Public;

final readonly class WidgetsData
{
    /**
     * @param  list<array{slug: string, name: string}>  $cities
     * @param  array<string, list<CurrencyRateData>>  $currencies  Group label => rates.
     */
    public function __construct(
        public array $cities,
        public string $city,
        public ?PrayerScheduleData $prayer,
        public ?WeatherData $weather,
        public array $currencies,
        public ?string $currencyDate,
        public ?GoldPriceData $gold,
    ) {}
}
