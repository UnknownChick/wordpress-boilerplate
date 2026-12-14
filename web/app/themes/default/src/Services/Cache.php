<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

/**
 * Thin wrapper around the WordPress transients API.
 *
 * Used by repositories to avoid repeating expensive lookups (ACF options,
 * WP_Query, ...) on every request. Transients automatically use a
 * persistent object cache (Redis/Memcached) when one is configured, so
 * this stays a good default even on larger sites.
 */
class Cache
{
	private const PREFIX = 'theme_';
	private const ENVELOPE = '__theme_cache_value_v1';

	/**
	 * Return the cached value for $key, or compute, cache and return it.
	 *
	 * @param int $ttl Time to live in seconds. 0 = forever.
	 */
	public function remember(string $key, int $ttl, callable $callback): mixed
	{
		$cacheKey = self::PREFIX . $key;
		$cached = get_transient($cacheKey);

		if ($cached !== false) {
			// Accept values created by older versions of the theme as well.
			return is_array($cached) && array_key_exists(self::ENVELOPE, $cached)
				? $cached[self::ENVELOPE]
				: $cached;
		}

		$value = $callback();

		// WordPress uses false as a cache-miss sentinel, so wrap all values.
		set_transient($cacheKey, [self::ENVELOPE => $value], $ttl);

		return $value;
	}

	public function forget(string $key): void
	{
		delete_transient(self::PREFIX . $key);
	}
}
