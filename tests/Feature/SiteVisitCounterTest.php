<?php

use App\Models\DailyVisit;
use Database\Seeders\SettingSeeder;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('public pages count one visitor per session per day and every page view, ignoring bots', function () {
    $browser = ['User-Agent' => 'Mozilla/5.0 (Macintosh) Safari/605.1.15'];

    $this->withHeaders($browser)->get(route('home'))->assertOk();
    $this->withHeaders($browser)->get(route('articles.index'))->assertOk();
    $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get(route('home'));

    expect(DailyVisit::sole())
        ->visitors->toBe(1)
        ->page_views->toBe(2);
});

test('prefetches and partial reloads are not counted as page views', function () {
    $browser = ['User-Agent' => 'Mozilla/5.0 (Macintosh) Safari/605.1.15'];

    $this->withHeaders([...$browser, 'Purpose' => 'prefetch'])->get(route('home'));
    $this->withHeaders([...$browser, 'X-Inertia' => 'true', 'X-Inertia-Partial-Data' => 'articles', 'X-Inertia-Partial-Component' => 'Home'])->get(route('home'));

    expect(DailyVisit::count())->toBe(0);
});
