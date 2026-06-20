<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CacheHelper
{
    /**
     * Cache drivers that support tags.
     */
    protected const TAGGED_DRIVERS = ['redis', 'memcached'];

    /**
     * Check if current cache driver supports tags.
     */
    public static function supportsTags(): bool
    {
        $driver = config('cache.default');

        return in_array($driver, self::TAGGED_DRIVERS);
    }

    /**
     * Remember data in cache with tags if supported, otherwise without tags.
     *
     * @return mixed
     */
    public static function remember(string $key, int $ttl, callable $callback, ?array $tags = null)
    {
        if ($tags && self::supportsTags()) {
            return Cache::tags($tags)->remember($key, $ttl, $callback);
        }

        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Flush cache by tags if supported, otherwise forget specific keys as fallback.
     *
     * @param  array  $fallbackKeys  Specific cache keys to forget when tags are unsupported
     */
    public static function flushTags(array $tags, array $fallbackKeys = []): void
    {
        if (self::supportsTags()) {
            Cache::tags($tags)->flush();

            return;
        }

        // Fallback: Forget specific cache keys when tags are not supported
        if (! empty($fallbackKeys)) {
            foreach ($fallbackKeys as $key) {
                Cache::forget($key);
            }

            return;
        }

        Log::warning('Cache tags not supported by current driver. Cache flush skipped.', [
            'driver' => config('cache.default'),
            'tags' => $tags,
        ]);
    }
}
