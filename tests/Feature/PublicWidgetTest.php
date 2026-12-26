<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $overrides  Replace the default fake for the same URL pattern.
 */
function fakeWidgetSources(array $overrides = []): void
{
    $slot = fn (string $time, int $temperature, string $description) => [
        'local_datetime' => "2026-12-26 {$time}:00",
        't' => $temperature,
        'weather_desc' => $description,
        'image' => "https://api-apps.bmkg.go.id/storage/icon/cuaca/{$description}-am.svg",
    ];

    Http::fake([
        'api.aladhan.com/*' => Http::response(['data' => [
            'timings' => ['Fajr' => '05:21', 'Dhuhr' => '12:39', 'Asr' => '16:02', 'Maghrib' => '18:33', 'Isha' => '19:48'],
            'date' => ['hijri' => ['day' => '17', 'month' => ['number' => 7], 'year' => '1448']],
        ]]),
        'api.bmkg.go.id/*' => Http::response([
            'lokasi' => ['desa' => 'Lueng Baro', 'kecamatan' => 'Suka Makmue'],
            'data' => [['cuaca' => [
                [$slot('08:00', 27, 'Cerah Berawan'), $slot('11:00', 30, 'Cerah')],
                [$slot('14:00', 29, 'Hujan Ringan'), $slot('17:00', 26, 'Berawan')],
            ]]],
        ]),
        // Yesterday (the newest file) is pricier than every earlier day.
        'cdn.jsdelivr.net/*' => function (Request $request) {
            $isYesterday = str_contains($request->url(), '@2026-12-25/');
            $rupiahPerUsd = $isYesterday ? 16000 : 15840;
            $rupiahPerGoldGram = $isYesterday ? 2_000_000 : 1_900_000;

            return Http::response(['idr' => [
                'usd' => 1 / $rupiahPerUsd,
                'sar' => 1 / 4266,
                'xau' => 1 / ($rupiahPerGoldGram * 31.1034768),
            ]]);
        },
        ...$overrides,
    ]);
}

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 26)->setTime(10, 0));
});

test('the widgets endpoint returns prayer times, weather, rates, and gold for the chosen city', function () {
    fakeWidgetSources();

    $this->getJson(route('widgets', ['kota' => 'nagan-raya']))
        ->assertOk()
        ->assertJsonPath('city', 'nagan-raya')
        ->assertJsonPath('prayer.hijriLabel', '17 Rajab 1448 H')
        ->assertJsonPath('prayer.times', ['Subuh' => '05:21', 'Dzuhur' => '12:39', 'Ashar' => '16:02', 'Maghrib' => '18:33', 'Isya' => '19:48'])
        ->assertJsonPath('weather.location', 'Lueng Baro, Suka Makmue')
        ->assertJsonPath('weather.temperature', 27)
        ->assertJsonPath('weather.time', '08.00 WIB')
        ->assertJsonPath('weather.upcoming.0.time', '11.00 WIB')
        ->assertJsonPath('weather.upcoming.1.description', 'Hujan Ringan')
        ->assertJsonPath('currencies.Utama.0.code', 'USD')
        ->assertJsonPath('currencies.Utama.0.rate', 16000)
        ->assertJsonPath('currencies.Utama.0.changePercent', 1.01)
        ->assertJsonPath('currencies.Timur Tengah.0.code', 'SAR')
        ->assertJsonPath('currencyDate', '25 Des 2026')
        ->assertJsonPath('gold.pricePerGram', 2_000_000)
        ->assertJsonPath('gold.pricePerMayam', 6_660_000)
        ->assertJsonPath('gold.dayChangePercent', 5.26)
        ->assertJsonPath('gold.monthChange', 333_000)
        ->assertJsonCount(31, 'gold.history.1 bulan');
});

test('an unknown city falls back to the default and every city is offered', function () {
    fakeWidgetSources();

    $this->getJson(route('widgets', ['kota' => 'atlantis']))
        ->assertOk()
        ->assertJsonPath('city', config('widgets.default_city'))
        ->assertJsonCount(count(config('widgets.cities')), 'cities');
});

test('a failing source hides only its own widget', function () {
    fakeWidgetSources(['api.aladhan.com/*' => Http::response(null, 500)]);

    $this->getJson(route('widgets'))
        ->assertOk()
        ->assertJsonPath('prayer', null)
        ->assertJsonPath('weather.temperature', 27)
        ->assertJsonPath('gold.pricePerGram', 2_000_000);
});
