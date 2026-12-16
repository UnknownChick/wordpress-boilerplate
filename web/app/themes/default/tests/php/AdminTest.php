<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Admin\Admin;
use Theme\Core\ClassDiscovery;
use Theme\Core\Container;

final class AdminTest extends TestCase
{
	private const HOOKS = [
		'theme/admin/customizations_enabled', 'acf/settings/show_admin', 'admin_bar_menu',
		'init', 'add_meta_boxes', 'admin_init', 'admin_head', 'admin_menu', 'admin_enqueue_scripts',
		'use_block_editor_for_post', 'use_block_editor_for_post_type',
		'should_load_remote_block_patterns', 'wp_dashboard_setup', 'admin_footer_text',
	];

	protected function setUp(): void
	{
		$this->clearHooks();
		$GLOBALS['test_is_admin'] = false;
		$GLOBALS['test_user_roles'] = [];
		$GLOBALS['test_removed_menu_pages'] = [];
		$GLOBALS['test_removed_submenu_pages'] = [];
		$GLOBALS['test_removed_meta_boxes'] = [];
		$GLOBALS['test_removed_post_type_support'] = [];
	}

	public function testServiceIsDiscoveredAndBootedInTheAdmin(): void
	{
		$classes = ClassDiscovery::find(dirname(__DIR__, 2) . '/src', 'Theme');
		self::assertContains(Admin::class, $classes);
		$GLOBALS['test_is_admin'] = true;
		ClassDiscovery::boot(Admin::class, Container::getInstance());
		do_action('init');

		self::assertFalse(apply_filters('use_block_editor_for_post', true));
	}

	public function testServiceDoesNotRegisterAdminHooksOnTheFrontend(): void
	{
		ClassDiscovery::boot(Admin::class, Container::getInstance());
		do_action('init');

		self::assertTrue(apply_filters('use_block_editor_for_post', true));
		self::assertFalse(has_action('admin_menu'));
	}

	protected function tearDown(): void
	{
		$this->clearHooks();
	}

	public function testCustomizationsAreEnabledByDefault(): void
	{
		(new Admin())->register();

		self::assertFalse(apply_filters('use_block_editor_for_post', true));
		self::assertFalse(apply_filters('use_block_editor_for_post_type', true));
		self::assertFalse(apply_filters('acf/settings/show_admin', true));
		self::assertNotFalse(has_filter('admin_footer_text'));
		self::assertNotFalse(has_action('admin_bar_menu'));
	}

	public function testCustomizationsCanStillBeDisabled(): void
	{
		add_filter('theme/admin/customizations_enabled', '__return_false');
		(new Admin())->register();

		self::assertTrue(apply_filters('use_block_editor_for_post', true));
		self::assertFalse(has_action('admin_menu'));
		self::assertFalse(has_filter('admin_footer_text'));
	}

	public function testMetaBoxesAreRemovedAfterTheyAreRegistered(): void
	{
		(new Admin())->register();
		do_action('admin_init');
		self::assertSame([], $GLOBALS['test_removed_meta_boxes']);
		self::assertContains(['post', 'trackbacks'], $GLOBALS['test_removed_post_type_support']);

		do_action('add_meta_boxes', 'post');
		self::assertSame([
			['postcustom', 'post', 'normal'],
			['postcustom', 'page', 'normal'],
		], $GLOBALS['test_removed_meta_boxes']);
	}

	public function testEditorMenusAreHiddenOnlyForTheEditorRole(): void
	{
		(new Admin())->register();
		$GLOBALS['test_user_roles'] = ['editor'];
		do_action('admin_menu');
		self::assertSame(['edit.php?post_type=page', 'tools.php'], $GLOBALS['test_removed_menu_pages']);

		$GLOBALS['test_removed_menu_pages'] = [];
		$GLOBALS['test_user_roles'] = ['administrator'];
		do_action('admin_menu');
		self::assertSame([], $GLOBALS['test_removed_menu_pages']);
	}

	public function testCustomizerLoaderIsRemovedAtItsRegisteredPriority(): void
	{
		add_action('admin_enqueue_scripts', '_wp_customize_loader_settings');
		(new Admin())->register();

		self::assertFalse(has_action('admin_enqueue_scripts', '_wp_customize_loader_settings'));
	}

	public function testAdminBarNodesAreRemoved(): void
	{
		(new Admin())->register();
		$bar = new class {
			public array $removed = [];
			public function remove_node(string $id): void { $this->removed[] = $id; }
		};

		do_action('admin_bar_menu', $bar);
		self::assertSame(['contribute', 'customize', 'search', 'wp-logo'], $bar->removed);
	}

	private function clearHooks(): void
	{
		foreach (self::HOOKS as $hook) {
			remove_all_filters($hook);
		}
	}
}
