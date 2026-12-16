<?php

use Theme\DTO\PostListQuery;
use Theme\Repositories\PostRepository;
use Theme\Repositories\SiteOptionsRepository;
use Theme\Services\Cache;
use Theme\Services\DatabaseOptimizer;
use Timber\Timber;

// Run with WP-CLI against an existing local installation. No posts or users are modified.
$failures = [];
$check = static function (bool $condition, string $message) use (&$failures): void {
	if ($condition) {
		WP_CLI::log('OK ' . $message);
	} else {
		$failures[] = $message;
		WP_CLI::warning($message);
	}
};

$escaped = Timber::compile_string('{{ value }}', ['value' => '<script>alert(1)</script>']);
$check(!str_contains($escaped, '<script>') && str_contains($escaped, '&lt;script&gt;'), 'Twig auto-escapes untrusted values');

$twig = (new \Timber\Loader())->get_twig();
$templates = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(get_theme_file_path('views'), FilesystemIterator::SKIP_DOTS));
$validTemplates = true;
foreach ($templates as $template) {
	if ($template->isFile() && $template->getExtension() === 'twig') {
		try {
			$twig->parse($twig->tokenize(new Twig\Source(file_get_contents($template->getPathname()), $template->getPathname())));
		} catch (Twig\Error\Error $error) {
			$validTemplates = false;
			WP_CLI::warning($error->getMessage());
		}
	}
}
$check($validTemplates, 'All Twig templates parse successfully');

$html = Timber::compile('partials/post-list-items.twig', ['posts' => [(object) [
	'link' => 'https://example.test/?q="value"',
	'title' => '<script>alert(1)</script>',
]]]);
$check(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;'), 'The post partial escapes titles');

$criteria = PostListQuery::fromRequest(['page' => '1', 'per_page' => '2', 'post_status' => 'private', 'post_type' => 'page']);
$posts = (new PostRepository())->publicPage($criteria);
$query = $posts->query();
$check($query !== null && $query->get('post_type') === 'post' && $query->get('post_status') === 'publish', 'Public queries cannot select private content or arbitrary post types');
$check($query !== null && $query->get('has_password') === false && (int) $query->get('posts_per_page') === 2, 'Public queries exclude password-protected posts and respect limits');
$check(has_action('wp_ajax_nopriv_theme_posts') !== false, 'Public posts endpoint is registered');
$check(has_action('wp_ajax_nopriv_contact_form') !== false, 'Public contact endpoint is registered');

$options = (new SiteOptionsRepository(new Cache()))->get();
$check(is_array($options->emailReceivers), 'Site options expose typed email recipients');
$unsafeCleanup = false;
$scheduledDelete = $GLOBALS['wp_filter']['wp_scheduled_delete'] ?? null;
if ($scheduledDelete instanceof WP_Hook) {
	foreach ($scheduledDelete->callbacks as $callbacks) {
		foreach ($callbacks as $callback) {
			$function = $callback['function'];
			if (is_array($function) && ($function[0] instanceof DatabaseOptimizer || $function[0] === DatabaseOptimizer::class)) {
				$unsafeCleanup = true;
			}
		}
	}
}
$check(!$unsafeCleanup, 'No destructive database cleanup is registered');

if ($failures !== []) {
	WP_CLI::error(count($failures) . ' integration check(s) failed.');
}

WP_CLI::success('Theme integration checks passed.');
