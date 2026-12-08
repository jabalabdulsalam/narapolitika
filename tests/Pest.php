<?php

use App\Jobs\GenerateMediaVariants;
use App\Services\SettingService;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

// InnoDB full-text indexes only see committed rows, so search tests cannot run inside a rolled-back transaction.
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Search', 'Migrations');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Keep the article seeder's image copies and WebP jobs out of the real public disk and queue, and offline.
 */
function fakeSeededMedia(): void
{
    Http::preventStrayRequests();
    Queue::fake([GenerateMediaVariants::class]);
    Storage::fake('public');
}

/**
 * Swap the real themes for the ones in tests/Fixtures/themes ("default" and "magazine").
 */
function useFixtureThemes(): ThemeService
{
    $themes = new ThemeService(app(SettingService::class), base_path('tests/Fixtures/themes'));
    app()->instance(ThemeService::class, $themes);

    return $themes;
}
