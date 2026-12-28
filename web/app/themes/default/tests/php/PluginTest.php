<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SiteToolkit\DTO\SiteOptionsDTO;
use SiteToolkit\Plugin;

final class PluginTest extends TestCase
{
	private array $hooks;
	private bool $isAdmin;

	protected function setUp(): void
	{
		$this->hooks = $GLOBALS['wp_filter'];
		$this->isAdmin = $GLOBALS['test_is_admin'];
		$GLOBALS['test_is_admin'] = false;

		foreach ([
			'init', 'after_setup_theme', 'admin_menu', 'post_row_actions',
			'wp_ajax_contact_form', 'wp_ajax_nopriv_contact_form', 'xmlrpc_enabled',
			'site_toolkit/site_options', 'theme/admin/customizations_enabled', 'the_generator',
			'theme/performance/disable_emojis', 'theme/performance/disable_embeds',
			'theme/performance/tune_heartbeat',
		] as $hook) {
			remove_all_filters($hook);
		}
	}

	protected function tearDown(): void
	{
		$GLOBALS['wp_filter'] = $this->hooks;
		$GLOBALS['test_is_admin'] = $this->isAdmin;
	}

	public function testBootRegistersBusinessServicesAndSiteOptions(): void
	{
		Plugin::boot();
		do_action('init');

		self::assertNotFalse(has_action('wp_ajax_nopriv_contact_form'));
		self::assertNotFalse(has_filter('xmlrpc_enabled'));
		self::assertNotFalse(has_filter('the_generator'));
		$options = apply_filters('site_toolkit/site_options', []);
		self::assertInstanceOf(SiteOptionsDTO::class, $options);
		self::assertSame([], $options->emailReceivers);
	}

	public function testAdminServicesStayDisabledOnFrontend(): void
	{
		Plugin::boot();
		do_action('init');

		self::assertFalse(has_action('admin_menu'));
		self::assertFalse(has_filter('post_row_actions'));
	}

	public function testAdminServicesRegisterInAdmin(): void
	{
		$GLOBALS['test_is_admin'] = true;
		Plugin::boot();
		do_action('init');

		self::assertNotFalse(has_action('admin_menu'));
		self::assertNotFalse(has_filter('post_row_actions'));
	}

	public function testMuPluginDoesNotReferenceThemeClasses(): void
	{
		$directory = dirname(__DIR__, 4) . '/mu-plugins/site-toolkit';
		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
		);
		$count = 0;

		foreach ($files as $file) {
			if (!$file->isFile() || $file->getExtension() !== 'php') {
				continue;
			}

			$contents = file_get_contents($file->getPathname());
			self::assertStringNotContainsString('Theme\\', $contents, $file->getPathname());
			$count++;
		}

		self::assertGreaterThan(0, $count);
	}
}
