<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SiteToolkit\Services\Cache;
use SiteToolkit\Services\RateLimiter;

final class CacheTest extends TestCase
{
	private array $originalServer;

	protected function setUp(): void
	{
		$this->originalServer = $_SERVER;
		$GLOBALS['test_transients'] = [];
		$GLOBALS['test_object_cache'] = [];
		$GLOBALS['test_using_object_cache'] = false;
	}

	protected function tearDown(): void
	{
		$_SERVER = $this->originalServer;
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

	public function testClientRateLimitUsesOnlyAValidRemoteAddress(): void
	{
		$limiter = new RateLimiter();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.1';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
		self::assertTrue($limiter->allowCurrentClient('posts', 1, 60));
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.2';
		self::assertFalse($limiter->allowCurrentClient('posts', 1, 60));

		$_SERVER['REMOTE_ADDR'] = '2001:db8::1';
		self::assertTrue($limiter->allowCurrentClient('posts', 1, 60));
		$_SERVER['REMOTE_ADDR'] = ['invalid'];
		self::assertTrue($limiter->allowCurrentClient('posts', 1, 60));
		$_SERVER['REMOTE_ADDR'] = 'invalid';
		self::assertFalse($limiter->allowCurrentClient('posts', 1, 60));
	}
}
