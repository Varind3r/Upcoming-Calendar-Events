<?php

namespace UpcomingCalendarEvents\Cache;

defined('ABSPATH') || exit;

class CacheManager
{
    private const OPTION_NAME = 'uce_cache_keys';
    private const TRANSIENT_PREFIX = 'uce_events_';

    public static function getCacheKey(array $parameters): string
    {
        $hash = md5(serialize($parameters));
        return sanitize_key(self::TRANSIENT_PREFIX . $hash);
    }

    public static function get(string $cacheKey)
    {
        return get_transient($cacheKey);
    }

    public static function set(string $cacheKey, $value, int $seconds): bool
    {
        self::registerCacheKey($cacheKey);
        return set_transient($cacheKey, $value, $seconds);
    }

    public static function clearAll(): void
    {
        $cacheKeys = get_option(self::OPTION_NAME, []);
        if (!is_array($cacheKeys)) {
            return;
        }

        foreach ($cacheKeys as $key) {
            delete_transient($key);
        }

        delete_option(self::OPTION_NAME);
    }

    private static function registerCacheKey(string $cacheKey): void
    {
        $cacheKeys = get_option(self::OPTION_NAME, []);
        if (!is_array($cacheKeys)) {
            $cacheKeys = [];
        }

        $cacheKeys[] = $cacheKey;
        $cacheKeys = array_unique($cacheKeys);
        update_option(self::OPTION_NAME, $cacheKeys);
    }
}
