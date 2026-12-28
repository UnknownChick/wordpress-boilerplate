<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Controllers\FrontPageController;
use Theme\Controllers\SearchController;
use Theme\Repositories\PostRepository;
use Timber\PostQuery;

final class ControllerTest extends TestCase
{
	protected function setUp(): void
	{
		$this->resetWordPressState();
	}

	protected function tearDown(): void
	{
		$this->resetWordPressState();
	}

	public function testStaticFrontPageUsesPageView(): void
	{
		$GLOBALS['test_is_page'] = true;
		$controller = new FrontPageController();

		self::assertSame('base/page.twig', $controller->view());
		self::assertSame([], $this->data($controller));
	}

	public function testPostsFrontPageUsesCoreIndexView(): void
	{
		$controller = new FrontPageController();

		self::assertSame('base/index.twig', $controller->view());
		self::assertSame([], $this->data($controller));
	}

	public function testSearchQueryIsNotEscapedBeforeTwig(): void
	{
		$postQuery = $this->createStub(PostQuery::class);
		$posts = $this->createStub(PostRepository::class);
		$posts->method('fromMainQuery')->willReturn($postQuery);
		$controller = new SearchController($posts);

		$data = $this->data($controller);

		self::assertSame([false], $GLOBALS['test_search_query_escaped']);
		self::assertSame('raw search', $data['query']);
		self::assertSame($postQuery, $data['posts']);
	}

	/** @return array<string, mixed> */
	private function data(object $controller): array
	{
		$method = new ReflectionMethod($controller, 'data');
		$method->setAccessible(true);
		$data = $method->invoke($controller);
		self::assertIsArray($data);

		return $data;
	}

	private function resetWordPressState(): void
	{
		$GLOBALS['test_is_page'] = false;
		$GLOBALS['test_search_query_escaped'] = [];
	}
}
