<?php

namespace App\Services;

use App\DTOs\SettingsData;
use App\Enums\MenuLocation;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingService
{
    private const CACHE_KEY = 'settings';

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::memo()->rememberForever(self::CACHE_KEY, fn (): array => Setting::query()->pluck('value', 'key')->all());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    /**
     * Footer column headings keyed by menu location; blank entries fall back to the defaults.
     *
     * @return array<string, string>
     */
    public function footerTitles(): array
    {
        $saved = (array) $this->get('footer_titles', []);

        return collect(MenuLocation::footer())
            ->mapWithKeys(fn (MenuLocation $location): array => [$location->value => filled($saved[$location->value] ?? null) ? $saved[$location->value] : $location->defaultFooterTitle()])
            ->all();
    }

    public function update(SettingsData $data): void
    {
        DB::transaction(function () use ($data): void {
            foreach ($data->toSettings() as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        Cache::memo()->forget(self::CACHE_KEY);
    }

    public function put(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::memo()->forget(self::CACHE_KEY);
    }
}
