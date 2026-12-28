<?php

declare(strict_types=1);

$themeDirectory = dirname(__DIR__, 2);
$bedrockDirectory = dirname($themeDirectory, 4);

define('ABSPATH', $bedrockDirectory . '/web/wp/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);

require $bedrockDirectory . '/vendor/autoload.php';
require ABSPATH . 'wp-includes/plugin.php';
require ABSPATH . 'wp-includes/utf8.php';
require ABSPATH . 'wp-includes/formatting.php';
require ABSPATH . 'wp-includes/kses.php';

$GLOBALS['test_theme_directory'] = $themeDirectory;
$GLOBALS['test_transients'] = [];
$GLOBALS['test_object_cache'] = [];
$GLOBALS['test_using_object_cache'] = false;
$GLOBALS['test_logged_in'] = false;
$GLOBALS['test_capabilities'] = [];
$GLOBALS['test_condition'] = false;
$GLOBALS['test_environment'] = 'development';
$GLOBALS['test_post_types'] = [];
$GLOBALS['test_is_admin'] = false;
$GLOBALS['test_user_roles'] = [];
$GLOBALS['test_removed_menu_pages'] = [];
$GLOBALS['test_removed_submenu_pages'] = [];
$GLOBALS['test_removed_meta_boxes'] = [];
$GLOBALS['test_removed_post_type_support'] = [];
$GLOBALS['test_is_page'] = false;
$GLOBALS['test_search_query_escaped'] = [];
$GLOBALS['test_acf_options_pages'] = [];
$GLOBALS['test_deregistered_scripts'] = [];

function __(string $message, string $domain = ''): string { return $message; }
function __return_false(): bool { return false; }
function get_option(string $key): mixed { return $key === 'blog_charset' ? 'UTF-8' : false; }
function is_utf8_charset(): bool { return true; }
function is_admin(): bool { return $GLOBALS['test_is_admin']; }
function wp_deregister_script(string $handle): void { $GLOBALS['test_deregistered_scripts'][] = $handle; }
function is_page(): bool { return $GLOBALS['test_is_page']; }
function get_search_query(bool $escaped = true): string
{
	$GLOBALS['test_search_query_escaped'][] = $escaped;

	return $escaped ? 'escaped search' : 'raw search';
}
function is_user_logged_in(): bool { return $GLOBALS['test_logged_in']; }
function current_user_can(string $capability, mixed ...$args): bool { return $GLOBALS['test_capabilities'][$capability] ?? false; }
function wp_get_current_user(): object { return (object) ['roles' => $GLOBALS['test_user_roles']]; }
function wp_verify_nonce(string $nonce, string $action): int|false { return $nonce === 'valid' ? 1 : false; }
function wp_salt(string $scheme): string { return 'unit-test-salt'; }
function wp_get_environment_type(): string { return $GLOBALS['test_environment']; }
function wp_using_ext_object_cache(): bool { return $GLOBALS['test_using_object_cache']; }
function wp_test_condition(): bool { return $GLOBALS['test_condition']; }
function get_theme_file_path(string $file): string { return $GLOBALS['test_theme_directory'] . '/' . $file; }
function get_theme_file_uri(string $file): string { return 'https://example.test/theme/' . $file; }
function register_post_type(string $key, array $options): void { $GLOBALS['test_post_types'][$key] = $options; }
function acf_add_options_page(array $page): array
{
	$GLOBALS['test_acf_options_pages'][] = $page;

	return $page;
}
function remove_menu_page(string $slug): void { $GLOBALS['test_removed_menu_pages'][] = $slug; }
function remove_submenu_page(string $parent, string $slug): void { $GLOBALS['test_removed_submenu_pages'][] = [$parent, $slug]; }
function remove_meta_box(string $id, string $screen, string $context): void { $GLOBALS['test_removed_meta_boxes'][] = [$id, $screen, $context]; }
function remove_post_type_support(string $type, string $feature): void { $GLOBALS['test_removed_post_type_support'][] = [$type, $feature]; }

function get_transient(string $key): mixed
{
	return $GLOBALS['test_transients'][$key] ?? false;
}

function set_transient(string $key, mixed $value, int $expiration = 0): bool
{
	$GLOBALS['test_transients'][$key] = $value;
	return true;
}

function delete_transient(string $key): bool
{
	unset($GLOBALS['test_transients'][$key]);
	return true;
}

function wp_cache_add(string $key, mixed $value, string $group, int $expiration): bool
{
	if (isset($GLOBALS['test_object_cache'][$group][$key])) return false;
	$GLOBALS['test_object_cache'][$group][$key] = $value;
	return true;
}

function wp_cache_incr(string $key, int $offset, string $group): int|false
{
	if (!isset($GLOBALS['test_object_cache'][$group][$key])) return false;
	return $GLOBALS['test_object_cache'][$group][$key] += $offset;
}

final class TestJsonResponse extends RuntimeException
{
	public function __construct(public readonly bool $success, public readonly array $data, public readonly int $status)
	{
		parent::__construct();
	}
}

function wp_send_json_success(array $data): never { throw new TestJsonResponse(true, $data, 200); }
function wp_send_json_error(array $data, int $status): never { throw new TestJsonResponse(false, $data, $status); }
