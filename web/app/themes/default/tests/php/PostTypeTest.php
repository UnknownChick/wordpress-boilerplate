<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Core\AbstractPostType;

final class FixtureBookType extends AbstractPostType
{
	protected function key(): string { return 'book'; }
	protected function labels(): array { return ['name' => 'Books']; }
	protected function options(): array { return ['public' => true]; }
}

final class FixtureInvalidType extends AbstractPostType
{
	protected function key(): string { return 'Not A Valid Key'; }
	protected function labels(): array { return []; }
}

final class PostTypeTest extends TestCase
{
	public function testRegistersConfiguredPostType(): void
	{
		$GLOBALS['test_post_types'] = [];
		(new FixtureBookType())->register();
		self::assertTrue($GLOBALS['test_post_types']['book']['public']);
		self::assertTrue($GLOBALS['test_post_types']['book']['show_in_rest']);
		self::assertSame(['name' => 'Books'], $GLOBALS['test_post_types']['book']['labels']);
	}

	public function testRejectsInvalidPostTypeKeys(): void
	{
		$this->expectException(InvalidArgumentException::class);
		(new FixtureInvalidType())->register();
	}
}
