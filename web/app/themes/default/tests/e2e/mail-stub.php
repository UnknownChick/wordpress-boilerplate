<?php

// Loaded only by the isolated Playwright PHP server, before WordPress boots.
if (getenv('WP_E2E_TESTING') !== '1' || getenv('WP_ENV') !== 'local'
	|| !preg_match('/^wp_e2e_[a-z0-9_]+$/', (string) getenv('DB_NAME'))) {
	http_response_code(500);
	exit('Invalid end-to-end test environment.');
}

// Keep the isolated browser suite offline and prevent outgoing email.
define('WP_HTTP_BLOCK_EXTERNAL', true);
header('X-WP-E2E-Mail-Stub: active');
$GLOBALS['wp_filter']['pre_wp_mail'][PHP_INT_MAX][] = [
	'function' => static fn () => true,
	'accepted_args' => 0,
];
