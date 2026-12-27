<?php

declare(strict_types=1);

namespace SiteToolkit\Services;

/** Fixed-window, best-effort throttling; use infrastructure limits as well. */
class RateLimiter
{
	/** Only trust REMOTE_ADDR; configure trusted proxies at the server level. */
	public function allowCurrentClient(string $action, int $maximum, int $seconds): bool
	{
		$ip = $_SERVER['REMOTE_ADDR'] ?? '';
		$ip = is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';

		return $this->allow($action . ':' . $ip, $maximum, $seconds);
	}

	public function allow(string $identifier, int $maximum, int $seconds): bool
	{
		$key = 'theme_rl_' . hash_hmac('sha256', $identifier, wp_salt('nonce'));
		$maximum = max(1, $maximum);
		$seconds = max(1, $seconds);

		if (wp_using_ext_object_cache()) {
			if (wp_cache_add($key, 1, 'theme_rate_limit', $seconds)) {
				return true;
			}

			$count = wp_cache_incr($key, 1, 'theme_rate_limit');

			// The key can expire between add and increment.
			return $count === false
				? wp_cache_add($key, 1, 'theme_rate_limit', $seconds)
				: $count <= $maximum;
		}

		// Transients are not atomic; use Redis or a reverse proxy for strict limits.
		$bucket = get_transient($key);
		$now = time();
		if (!is_array($bucket) || ($bucket['expires'] ?? 0) <= $now) {
			$bucket = ['count' => 0, 'expires' => $now + $seconds];
		}

		if ($bucket['count'] >= $maximum) {
			return false;
		}

		$bucket['count']++;
		set_transient($key, $bucket, max(1, $bucket['expires'] - $now));

		return true;
	}
}
