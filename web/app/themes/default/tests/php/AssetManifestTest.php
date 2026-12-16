<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Services\AssetManifest;
use Theme\Services\TwigExtensions;

final class AssetManifestTest extends TestCase
{
	private string $originalPath;

	protected function setUp(): void
	{
		$this->originalPath = $GLOBALS['test_theme_directory'];
		$GLOBALS['test_theme_directory'] = __DIR__ . '/fixtures/theme';
	}

	protected function tearDown(): void
	{
		$GLOBALS['test_theme_directory'] = $this->originalPath;
	}

	public function testManifestResolvesStylesFromImportsOnce(): void
	{
		$manifest = new AssetManifest();
		self::assertSame('assets/app-abc.js', $manifest->entry('resources/js/app.js')['file']);
		self::assertSame(['assets/shared.css', 'assets/app.css'], $manifest->styles('resources/js/app.js'));
		self::assertNull($manifest->entry('missing'));
	}

	public function testStaticAssetPathsCannotTraverseOrUseExternalUrls(): void
	{
		$assets = new TwigExtensions();
		self::assertSame('https://example.test/theme/assets/imgs/logo.svg', $assets->asset('imgs/logo.svg'));
		self::assertSame('', $assets->asset('../secret'));
		self::assertSame('', $assets->asset('%2e%2e/secret'));
		self::assertSame('', $assets->asset('https://evil.example/x'));
	}
}
