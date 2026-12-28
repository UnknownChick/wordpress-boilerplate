<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class AutoloadTest extends TestCase
{
	public function testClassesCanBeAutoloadedWithoutWordPressBootstrap(): void
	{
		$autoload = dirname(dirname(__DIR__, 2), 4) . '/vendor/autoload.php';
		$code = <<<'PHP'
require $argv[1];

if (defined('ABSPATH')) {
    fwrite(STDERR, 'ABSPATH must not be defined for this test.');
    exit(1);
}

foreach ([
    'Theme\\Core\\Container',
    'Theme\\DTO\\PostListQuery',
    'Theme\\Ajax\\PostsAjax',
    'Theme\\Models\\Post',
    'SiteToolkit\\Plugin',
    'SiteToolkit\\Core\\AjaxController',
    'SiteToolkit\\Ajax\\ContactFormAjax',
    'SiteToolkit\\Services\\PerformanceOptimizer',
] as $class) {
    if (!class_exists($class)) {
        fwrite(STDERR, 'Could not load ' . $class);
        exit(1);
    }
}

if (!interface_exists('Theme\\Contracts\\Registerable')) {
    fwrite(STDERR, 'Could not load the Registerable interface.');
    exit(1);
}

echo 'autoload-ok';
PHP;

		[$status, $output, $error] = $this->runPhp($code, $autoload);
		self::assertSame(0, $status, $error);
		self::assertSame('autoload-ok', $output, 'Autoload stopped before the classes were loaded. ' . $error);
	}

	public function testWordPressEntryPointsStillStopOutsideWordPress(): void
	{
		$themeDirectory = dirname(__DIR__, 2);
		$code = 'require $argv[1]; echo "entrypoint-executed";';

		$muPlugin = dirname(__DIR__, 4) . '/mu-plugins/site-toolkit/site-toolkit.php';
		$entryPoints = array_merge(glob($themeDirectory . '/*.php') ?: [], [$muPlugin]);
		self::assertFileExists($muPlugin);
		self::assertNotEmpty($entryPoints);

		foreach ($entryPoints as $entryPoint) {
			[$status, $output, $error] = $this->runPhp($code, $entryPoint);
			self::assertSame(0, $status, $error);
			self::assertSame('', $output, basename($entryPoint) . ' must stop before executing outside WordPress.');
		}
	}

	public function testClosedEmptyCommentsStopWhenCountIsNumericString(): void
	{
		$themeDirectory = dirname(__DIR__, 2);
		$code = <<<'PHP'
define('ABSPATH', '/tmp/');
function post_password_required(): bool { return false; }
function comments_open(): bool { return false; }
function get_comments_number(): string { return '0'; }
require $argv[1];
echo 'comments-rendered';
PHP;

		[$status, $output, $error] = $this->runPhp($code, $themeDirectory . '/comments.php');

		self::assertSame(0, $status, $error);
		self::assertSame('comments-rendered', $output);
	}

	/** @return array{int, string, string} */
	private function runPhp(string $code, string $path): array
	{
		if (!function_exists('proc_open')) {
			self::markTestSkipped('proc_open is required to test a separate PHP process.');
		}

		$process = proc_open([PHP_BINARY, '-r', $code, $path], [
			0 => ['pipe', 'r'],
			1 => ['pipe', 'w'],
			2 => ['pipe', 'w'],
		], $pipes);

		self::assertIsResource($process);
		fclose($pipes[0]);
		$output = stream_get_contents($pipes[1]);
		fclose($pipes[1]);
		$error = stream_get_contents($pipes[2]);
		fclose($pipes[2]);

		return [proc_close($process), $output, $error];
	}
}
