<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Versioned fragment cache. Works with any cache driver (file, redis, database):
 * bumping the version invalidates every fragment at once without tag support.
 */
class ContentCache
{
    public const VERSION_KEY = 'content_cache_version';

    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn () => 1);
    }

    public static function remember(string $key, int $seconds, callable $callback): mixed
    {
        $locale = app()->getLocale();

        return Cache::remember('cc:'.self::version().':'.$locale.':'.$key, $seconds, $callback);
    }

    /** Invalidate all homepage/menu/article fragments (called on publish/update). */
    public static function bump(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }
}
