<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SiteToolkit\Services\PerformanceOptimizer;

final class PerformanceOptimizerTest extends TestCase
{
	private const HOOKS = [
		'wp_head', 'admin_print_scripts', 'wp_print_styles', 'admin_print_styles',
		'the_content_feed', 'comment_text_rss', 'wp_mail', 'tiny_mce_plugins',
		'wp_resource_hints', 'the_generator', 'embed_oembed_discover',
		'wp_enqueue_scripts', 'heartbeat_settings',
		'theme/performance/disable_emojis', 'theme/performance/disable_embeds',
		'theme/performance/tune_heartbeat',
	];

	private bool $isAdmin;

	protected function setUp(): void
	{
		$this->clearHooks();
		$this->isAdmin = $GLOBALS['test_is_admin'];
		$GLOBALS['test_is_admin'] = false;
		$GLOBALS['test_deregistered_scripts'] = [];
	}

	protected function tearDown(): void
	{
		$this->clearHooks();
		$GLOBALS['test_is_admin'] = $this->isAdmin;
		$GLOBALS['test_deregistered_scripts'] = [];
	}

	public function testHeadCleanupIsEnabledAndOptionalFeaturesAreOptIn(): void
	{
		$callbacks = [
			'rsd_link', 'wlwmanifest_link', 'wp_generator', 'wp_shortlink_wp_head',
			'adjacent_posts_rel_link_wp_head',
		];
		foreach ($callbacks as $callback) {
			add_action('wp_head', $callback);
		}

		(new PerformanceOptimizer())->register();

		foreach ($callbacks as $callback) {
			self::assertFalse(has_action('wp_head', $callback));
		}
		self::assertNotFalse(has_filter('the_generator'));
		self::assertFalse(has_filter('tiny_mce_plugins'));
		self::assertFalse(has_filter('embed_oembed_discover'));
		self::assertFalse(has_filter('heartbeat_settings'));
	}

	public function testOptionalFeaturesCanBeEnabledExplicitly(): void
	{
		add_filter('theme/performance/disable_emojis', static fn (): bool => true);
		add_filter('theme/performance/disable_embeds', static fn (): bool => true);
		add_filter('theme/performance/tune_heartbeat', static fn (): bool => true);
		add_action('wp_head', 'print_emoji_detection_script', 7);
		add_action('wp_head', 'wp_oembed_add_discovery_links');
		add_action('wp_head', 'wp_oembed_add_host_js');

		(new PerformanceOptimizer())->register();

		self::assertFalse(has_action('wp_head', 'print_emoji_detection_script', 7));
		self::assertFalse(has_action('wp_head', 'wp_oembed_add_discovery_links'));
		self::assertFalse(has_action('wp_head', 'wp_oembed_add_host_js'));
		self::assertSame(
			['textcolor'],
			array_values(apply_filters('tiny_mce_plugins', ['wpemoji', 'textcolor']))
		);
		self::assertSame(
			['https://example.test'],
			array_values(apply_filters(
				'wp_resource_hints',
				['https://s.w.org', 'https://example.test'],
				'dns-prefetch'
			))
		);
		self::assertFalse(apply_filters('embed_oembed_discover', true));
		self::assertSame(60, apply_filters('heartbeat_settings', ['interval' => 15])['interval']);

		do_action('wp_enqueue_scripts');
		self::assertSame(['wp-embed', 'heartbeat'], $GLOBALS['test_deregistered_scripts']);
	}

	public function testHeartbeatIsKeptInAdmin(): void
	{
		add_filter('theme/performance/tune_heartbeat', static fn (): bool => true);
		(new PerformanceOptimizer())->register();
		$GLOBALS['test_is_admin'] = true;

		do_action('wp_enqueue_scripts');

		self::assertSame([], $GLOBALS['test_deregistered_scripts']);
	}

	private function clearHooks(): void
	{
		foreach (self::HOOKS as $hook) {
			remove_all_filters($hook);
		}
	}
}
