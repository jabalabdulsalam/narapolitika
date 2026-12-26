<?php

namespace App\DTOs\Public;

final readonly class PrayerScheduleData
{
    /**
     * @param  array<string, string>  $times  Prayer name (Subuh, Dzuhur, Ashar, Maghrib, Isya) => "HH:MM" WIB.
     */
    public function __construct(
        public string $dateLabel,
        public string $hijriLabel,
        public array $times,
    ) {}
}
