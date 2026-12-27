<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Timber\Twig\Extension\OutputBufferExtension;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class TemplateTest extends TestCase
{
	public function testHeaderHookRunsBeforeHeadAndMarkupStaysInBody(): void
	{
		$this->assertHeaderRendering(false);
	}

	public function testHeaderCaptureAlsoWorksWithYield(): void
	{
		$this->assertHeaderRendering(true);
	}

	private function assertHeaderRendering(bool $useYield): void
	{
		$events = [];
		$twig = new Environment(
			new FilesystemLoader(dirname(__DIR__, 2) . '/views'),
			['autoescape' => 'html', 'use_yield' => $useYield]
		);
		if ($useYield || Environment::MAJOR_VERSION >= 4) {
			$twig->addExtension(new OutputBufferExtension());
		}
		$twig->addFunction(new TwigFunction('function', static function (string $name) use (&$events): void {
			$events[] = $name;
			echo match ($name) {
				'get_header' => '<header id="test-header">Header</header>',
				'wp_head' => '<meta name="test-head" content="head">',
				'wp_body_open' => '<span id="test-body-open"></span>',
				'get_footer' => '<footer>Footer</footer>',
				'wp_footer' => '<span id="test-footer"></span>',
				default => '',
			};
		}));

		$html = $twig->render('base.twig', [
			'site' => ['language_attributes' => 'lang="fr"', 'charset' => 'UTF-8'],
			'body_class' => 'test-body',
			'main_class' => null,
		]);

		self::assertSame(['get_header', 'wp_head', 'wp_body_open', 'get_footer', 'wp_footer'], $events);
		self::assertTrue(str_starts_with($html, '<!DOCTYPE html>'));
		self::assertStringContainsString('<header id="test-header">Header</header>', $html);
		self::assertStringNotContainsString('&lt;header', $html);

		$bodyOpen = strpos($html, 'id="test-body-open"');
		$header = strpos($html, 'id="test-header"');
		$main = strpos($html, '<main');
		self::assertNotFalse($bodyOpen);
		self::assertNotFalse($header);
		self::assertNotFalse($main);
		self::assertTrue($bodyOpen < $header && $header < $main);
	}
}
