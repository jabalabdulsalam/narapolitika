<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for public pages. Flushing bumps a version number, so every cached entry
 * becomes unreachable at once without needing cache tags.
 */
class PublicCacheService
{
    public const TTL_SECONDS = 300;

    private const VERSION_KEY = 'public-cache:version';

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $key, Closure $callback): mixed
    {
        return Cache::remember("public-cache:{$this->version()}:{$key}", self::TTL_SECONDS, $callback);
    }

    public function flush(): void
    {
        Cache::forever(self::VERSION_KEY, $this->version() + 1);
    }

    private function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
