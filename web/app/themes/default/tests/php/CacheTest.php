<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Services\Cache;
use Theme\Services\RateLimiter;

final class CacheTest extends TestCase
{
	protected function setUp(): void
	{
		$GLOBALS['test_transients'] = [];
		$GLOBALS['test_object_cache'] = [];
		$GLOBALS['test_using_object_cache'] = false;
	}

	public function testFalseCanBeCachedAndInvalidated(): void
	{
		$cache = new Cache();
		$calls = 0;
		$compute = static function () use (&$calls): bool { $calls++; return false; };

		self::assertFalse($cache->remember('false', 60, $compute));
		self::assertFalse($cache->remember('false', 60, $compute));
		self::assertSame(1, $calls);
		$cache->forget('false');
		$cache->remember('false', 60, $compute);
		self::assertSame(2, $calls);
	}

	public function testLegacyCachedValuesStillWork(): void
	{
		$GLOBALS['test_transients']['theme_old'] = 'legacy';
		self::assertSame('legacy', (new Cache())->remember('old', 60, static fn () => 'new'));
	}

	public function testRateLimitUsesFixedWindowWithoutPersistentCache(): void
	{
		$limiter = new RateLimiter();
		self::assertTrue($limiter->allow('visitor-a', 2, 60));
		self::assertTrue($limiter->allow('visitor-a', 2, 60));
		self::assertFalse($limiter->allow('visitor-a', 2, 60));
		self::assertTrue($limiter->allow('visitor-b', 2, 60));
		self::assertStringNotContainsString('visitor-a', array_key_first($GLOBALS['test_transients']));
		$key = array_key_first($GLOBALS['test_transients']);
		$GLOBALS['test_transients'][$key]['expires'] = time() - 1;
		self::assertTrue($limiter->allow('visitor-a', 2, 60));
	}

	public function testRateLimitUsesAtomicObjectCacheWhenAvailable(): void
	{
		$GLOBALS['test_using_object_cache'] = true;
		$limiter = new RateLimiter();
		self::assertTrue($limiter->allow('visitor-a', 1, 60));
		self::assertFalse($limiter->allow('visitor-a', 1, 60));
	}
}
