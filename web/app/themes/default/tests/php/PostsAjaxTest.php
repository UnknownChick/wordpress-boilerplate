<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Ajax\PostsAjax;
use Theme\Repositories\PostRepository;
use SiteToolkit\Services\RateLimiter;

final class PostsAjaxTest extends TestCase
{
	private array $originalServer;
	private array $originalPost;

	protected function setUp(): void
	{
		$this->originalServer = $_SERVER;
		$this->originalPost = $_POST;
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST = ['nonce' => 'valid'];
	}

	protected function tearDown(): void
	{
		$_SERVER = $this->originalServer;
		$_POST = $this->originalPost;
	}

	public function testThrottledRequestsDoNotQueryPosts(): void
	{
		$posts = $this->createMock(PostRepository::class);
		$posts->expects(self::never())->method('publicPage');
		$limiter = $this->createMock(RateLimiter::class);
		$limiter->expects(self::once())->method('allowCurrentClient')
			->with('theme_posts', 60, MINUTE_IN_SECONDS)->willReturn(false);

		try {
			(new PostsAjax($posts, $limiter))->dispatch();
			self::fail('Expected an AJAX error response.');
		} catch (TestJsonResponse $response) {
			self::assertFalse($response->success);
			self::assertSame(429, $response->status);
		}
	}

	public function testInvalidNoncesAreRejectedBeforeTheRateLimiter(): void
	{
		$_POST['nonce'] = 'invalid';
		$posts = $this->createMock(PostRepository::class);
		$posts->expects(self::never())->method('publicPage');
		$limiter = $this->createMock(RateLimiter::class);
		$limiter->expects(self::never())->method('allowCurrentClient');

		try {
			(new PostsAjax($posts, $limiter))->dispatch();
			self::fail('Expected an AJAX error response.');
		} catch (TestJsonResponse $response) {
			self::assertSame(403, $response->status);
		}
	}
}
