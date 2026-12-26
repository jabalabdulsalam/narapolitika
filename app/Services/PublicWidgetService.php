<?php

namespace App\Services;

use App\DTOs\Public\CurrencyRateData;
use App\DTOs\Public\GoldPriceData;
use App\DTOs\Public\PrayerScheduleData;
use App\DTOs\Public\WeatherData;
use App\DTOs\Public\WidgetsData;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Home page widgets fed by public APIs: prayer times (Aladhan, Kemenag method), weather (BMKG),
 * and rupiah exchange rates plus gold (fawazahmed0 currency-api). Every source is cached and may fail on its own.
 */
class PublicWidgetService
{
    /** @var array<string, list<string>> */
    public const CURRENCY_GROUPS = [
        'Utama' => ['usd', 'eur', 'gbp', 'aud'],
        'Asia' => ['sgd', 'myr', 'jpy', 'cny'],
        'Timur Tengah' => ['sar', 'aed', 'qar', 'kwd'],
    ];

    /** @var array<string, array{int, int}> Range label => [days back, sample every N days]. */
    public const GOLD_RANGES = [
        '1 bulan' => [30, 1],
        '6 bulan' => [182, 7],
        '1 tahun' => [364, 14],
    ];

    public const MAYAM_GRAMS = 3.33;

    private const TROY_OUNCE_GRAMS = 31.1034768;

    private const FAILURE_TTL = 600;

    private const TIMEOUT = 8;

    private const RATES_URL = 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@%s/v1/currencies/idr.json';

    private const PRAYERS = ['Subuh' => 'Fajr', 'Dzuhur' => 'Dhuhr', 'Ashar' => 'Asr', 'Maghrib' => 'Maghrib', 'Isya' => 'Isha'];

    private const HIJRI_MONTHS = [1 => 'Muharram', 'Safar', 'Rabiul Awal', 'Rabiul Akhir', 'Jumadil Awal', 'Jumadil Akhir', 'Rajab', 'Syakban', 'Ramadan', 'Syawal', 'Zulkaidah', 'Zulhijah'];

    public function forCity(?string $slug): WidgetsData
    {
        /** @var array<string, array{name: string, adm4: string, latitude: float, longitude: float}> $cities */
        $cities = config('widgets.cities');
        $slug = array_key_exists((string) $slug, $cities) ? (string) $slug : (string) config('widgets.default_city');
        [$currencies, $currencyDate, $gold] = $this->cached('widgets.markets', 3 * 3600, fn () => $this->fetchMarkets()) ?? [[], null, null];

        return new WidgetsData(
            cities: collect($cities)->map(fn (array $city, string $key): array => ['slug' => $key, 'name' => $city['name']])->values()->all(),
            city: $slug,
            prayer: $this->cached("widgets.prayer.{$slug}.".today()->toDateString(), 86400, fn () => $this->fetchPrayer($cities[$slug])),
            weather: $this->cached("widgets.weather.{$slug}", 3600, fn () => $this->fetchWeather($cities[$slug])),
            currencies: $currencies,
            currencyDate: $currencyDate,
            gold: $gold,
        );
    }

    /**
     * Failures are cached briefly as false so a down API is not hit on every page view.
     *
     * @template T
     *
     * @param  Closure(): T  $fetch
     * @return T|null
     */
    private function cached(string $key, int $seconds, Closure $fetch): mixed
    {
        $value = Cache::get($key);

        if ($value !== null) {
            return $value === false ? null : $value;
        }

        $value = rescue($fetch);
        Cache::put($key, $value ?? false, $value === null ? self::FAILURE_TTL : $seconds);

        return $value;
    }

    /**
     * @param  array{latitude: float, longitude: float}  $city
     */
    private function fetchPrayer(array $city): PrayerScheduleData
    {
        $today = CarbonImmutable::today();
        $data = Http::timeout(self::TIMEOUT)
            ->get("https://api.aladhan.com/v1/timings/{$today->format('d-m-Y')}", [
                'latitude' => $city['latitude'],
                'longitude' => $city['longitude'],
                'method' => 20,
                'timezonestring' => 'Asia/Jakarta',
            ])
            ->throw()
            ->json('data');
        $hijri = $data['date']['hijri'];

        return new PrayerScheduleData(
            dateLabel: $today->translatedFormat('l, d F Y'),
            hijriLabel: sprintf('%d %s %s H', $hijri['day'], self::HIJRI_MONTHS[$hijri['month']['number']], $hijri['year']),
            times: array_map(fn (string $key): string => substr($data['timings'][$key], 0, 5), self::PRAYERS),
        );
    }

    /**
     * The current reading is the latest 3-hour forecast slot that has started; the next two follow it.
     *
     * @param  array{adm4: string}  $city
     */
    private function fetchWeather(array $city): WeatherData
    {
        $response = Http::timeout(self::TIMEOUT)->get('https://api.bmkg.go.id/publik/prakiraan-cuaca', ['adm4' => $city['adm4']])->throw();
        $slots = collect($response->json('data.0.cuaca'))->flatten(1)->sortBy('local_datetime')->values();
        $now = now()->format('Y-m-d H:i:s');
        $current = $slots->filter(fn (array $slot): bool => $slot['local_datetime'] <= $now)->keys()->last() ?? 0;

        $slot = fn (array $slot): array => [
            'time' => CarbonImmutable::parse($slot['local_datetime'])->format('H.i').' WIB',
            'temperature' => (int) $slot['t'],
            'description' => (string) $slot['weather_desc'],
            'iconUrl' => str_replace(' ', '%20', (string) $slot['image']),
        ];
        $reading = $slot($slots[$current]);

        return new WeatherData(
            location: $response->json('lokasi.desa').', '.$response->json('lokasi.kecamatan'),
            time: $reading['time'],
            temperature: $reading['temperature'],
            description: $reading['description'],
            iconUrl: $reading['iconUrl'],
            upcoming: $slots->slice($current + 1, 2)->map($slot)->values()->all(),
        );
    }

    /**
     * @return array{array<string, list<CurrencyRateData>>, string, GoldPriceData|null}|null
     */
    private function fetchMarkets(): ?array
    {
        $series = collect($this->ratesOn($this->sampleDates()));

        if ($series->isEmpty()) {
            return null;
        }

        $latest = CarbonImmutable::parse($series->keys()->last());
        $daily = $series->filter(fn (array $rates, string $date): bool => $date >= $latest->subDays(30)->toDateString());

        $currencies = array_map(fn (array $codes): array => array_values(array_filter(array_map(function (string $code) use ($daily): ?CurrencyRateData {
            $history = $daily->pluck($code)->filter()->values();

            return $history->isEmpty() ? null : new CurrencyRateData(
                code: strtoupper($code),
                rate: round($history->last(), 4),
                changePercent: $this->percentChange($history->get($history->count() - 2, $history->last()), $history->last()),
                history: $history->map(fn (float $rate): float => round($rate, 4))->all(),
            );
        }, $codes))), self::CURRENCY_GROUPS);

        return [$currencies, $latest->translatedFormat('d M Y'), $this->gold($series, $daily, $latest)];
    }

    /**
     * @param  Collection<string, array<string, float>>  $series
     * @param  Collection<string, array<string, float>>  $daily
     */
    private function gold(Collection $series, Collection $daily, CarbonImmutable $latest): ?GoldPriceData
    {
        $perMayam = fn (array $rates): ?float => isset($rates['xau']) ? $rates['xau'] / self::TROY_OUNCE_GRAMS * self::MAYAM_GRAMS : null;
        $month = $daily->map($perMayam)->filter()->values();

        if ($month->isEmpty()) {
            return null;
        }

        $history = [];

        foreach (self::GOLD_RANGES as $label => [$days, $step]) {
            $history[$label] = $series
                ->filter(fn (array $rates, string $date): bool => $date >= $latest->subDays($days)->toDateString()
                    && ((int) CarbonImmutable::parse($date)->diffInDays($latest) % $step === 0))
                ->map($perMayam)->filter()->map(fn (float $price): float => round($price))->values()->all();
        }

        $price = $month->last();

        return new GoldPriceData(
            pricePerMayam: (int) round($price),
            pricePerGram: (int) round($price / self::MAYAM_GRAMS),
            dayChangePercent: $this->percentChange($month->get($month->count() - 2, $price), $price),
            monthChange: (int) round($price - $month->first()),
            monthChangePercent: $this->percentChange($month->first(), $price),
            date: $latest->translatedFormat('d M Y'),
            history: $history,
        );
    }

    private function percentChange(float $from, float $to): float
    {
        return $from > 0 ? round(($to - $from) / $from * 100, 2) : 0.0;
    }

    /**
     * Days the charts need, counted back from yesterday (today's file is published late).
     *
     * @return list<string>
     */
    private function sampleDates(): array
    {
        $anchor = CarbonImmutable::yesterday();
        $dates = [];

        foreach (self::GOLD_RANGES as [$days, $step]) {
            for ($offset = 0; $offset <= $days; $offset += $step) {
                $dates[] = $anchor->subDays($offset)->toDateString();
            }
        }

        return array_values(array_unique($dates));
    }

    /**
     * Rupiah per unit for each needed currency and gold (per troy ounce), keyed by date, oldest first.
     * A past day's rates never change, so each date is cached forever once fetched.
     *
     * @param  list<string>  $dates
     * @return array<string, array<string, float>>
     */
    private function ratesOn(array $dates): array
    {
        $codes = [...array_merge(...array_values(self::CURRENCY_GROUPS)), 'xau'];
        $missing = array_values(array_filter($dates, fn (string $date): bool => ! Cache::has("widgets.rates.{$date}")));

        if ($missing !== []) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn (string $date) => $pool->as($date)->timeout(self::TIMEOUT)->get(sprintf(self::RATES_URL, $date)),
                $missing,
            ));

            foreach ($responses as $date => $response) {
                if ($response instanceof Response && $response->successful()) {
                    $perRupiah = (array) $response->json('idr');
                    Cache::forever("widgets.rates.{$date}", collect($codes)
                        ->filter(fn (string $code): bool => ! empty($perRupiah[$code]))
                        ->mapWithKeys(fn (string $code): array => [$code => 1 / $perRupiah[$code]])
                        ->all());
                }
            }
        }

        return collect($dates)
            ->mapWithKeys(fn (string $date): array => [$date => Cache::get("widgets.rates.{$date}")])
            ->filter()
            ->sortKeys()
            ->all();
    }
}
