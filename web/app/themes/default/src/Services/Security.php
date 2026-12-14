<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

use Theme\Contracts\Registerable;
use WP_Error;
use WP_REST_Request;

class Security implements Registerable
{
	public function register(): void
	{
		add_filter('login_errors', static fn () => __('Une erreur est survenue lors de la connexion.', 'default'));
		add_filter('xmlrpc_enabled', '__return_false');
		add_filter('rest_pre_dispatch', [$this, 'restrictRestUsers'], 10, 3);
		add_action('send_headers', [$this, 'addSecurityHeaders']);
	}

	/** Optional: protect anonymous user enumeration without breaking the editor. */
	public function restrictRestUsers(mixed $result, mixed $server, WP_REST_Request $request): mixed
	{
		if ($result !== null || !apply_filters('theme/security/restrict_rest_users', false) || is_user_logged_in()) {
			return $result;
		}

		if (preg_match('#^/wp/v2/users(?:/\d+)?/?$#', $request->get_route())) {
			return new WP_Error('rest_forbidden', __('Accès non autorisé.', 'default'), ['status' => 401]);
		}

		return $result;
	}

	public function addSecurityHeaders(): void
	{
		if (headers_sent()) {
			return;
		}

		header_remove('X-Powered-By');
		header('X-Frame-Options: SAMEORIGIN');
		header('X-Content-Type-Options: nosniff');
		header('Referrer-Policy: strict-origin-when-cross-origin');
		header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

		// Do not force HTTPS on sibling domains or advertise HSTS over HTTP.
		if (is_ssl()) {
			header('Strict-Transport-Security: max-age=31536000');
		}
	}
}
