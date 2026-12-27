<?php

declare(strict_types=1);

namespace SiteToolkit\Core;

/**
 * Base class for admin-ajax.php based AJAX endpoints.
 *
 * Child classes declare their action and handle() method, then explicitly
 * choose their public visibility and authorization. Registration is wired
 * by the consuming plugin or theme.
 *
 * @see \SiteToolkit\Ajax\ContactFormAjax for a full example.
 */
abstract class AjaxController
{
	/**
	 * WordPress nonce action shared by every AJAX endpoint. The matching
	 * nonce is localized by the consuming frontend as `window.themeAjax.nonce`.
	 */
	public const NONCE_ACTION = 'theme_ajax';
	public const NONCE_FIELD = 'nonce';

	/**
	 * The `action` request parameter used to route to this endpoint
	 * (i.e. the suffix of `wp_ajax_{action}`).
	 */
	abstract protected function action(): string;

	/**
	 * Public visibility only controls nopriv hook registration. It does not
	 * grant authorization; public endpoints must opt in separately below.
	 */
	protected function isPublic(): bool
	{
		return false;
	}

	/** Deny by default. Every endpoint must explicitly authorize its callers. */
	protected function isAuthorized(): bool
	{
		return false;
	}

	/**
	 * Handle the request and return the response payload.
	 * Throw a SiteToolkit\Core\AjaxException to short-circuit with a JSON
	 * error response (e.g. validation failure).
	 *
	 * @return array<string, mixed>
	 */
	abstract protected function handle(): array;

	public function register(): void
	{
		add_action('wp_ajax_' . $this->action(), [$this, 'dispatch']);

		if ($this->isPublic()) {
			add_action('wp_ajax_nopriv_' . $this->action(), [$this, 'dispatch']);
		}
	}

	/**
	 * Entry point wired to the wp_ajax_* hooks. Verifies the nonce, runs
	 * handle() and always terminates the request with a JSON response.
	 */
	public function dispatch(): void
	{
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
			$this->error(__('Méthode non autorisée.', 'default'), 405);
			return;
		}

		if (!$this->verifyNonce()) {
			$this->error(__('Requête invalide ou expirée, veuillez rafraîchir la page.', 'default'), 403);
			return;
		}

		if (!$this->isAuthorized()) {
			$this->error(__('Accès non autorisé.', 'default'), 403);
			return;
		}

		try {
			$data = $this->handle();
		} catch (AjaxException $exception) {
			$status = $exception->getCode();
			$this->error($exception->getMessage(), $status >= 400 && $status <= 599 ? $status : 400);
			return;
		} catch (\Throwable $exception) {
			// Never expose exception messages or stack traces to an AJAX client.
			error_log(defined('WP_DEBUG') && WP_DEBUG
				? (string) $exception
				: 'SiteToolkit AJAX [' . $this->action() . '] failed: ' . get_class($exception));
			$this->error(__('Une erreur interne est survenue.', 'default'), 500);
			return;
		}

		$this->success($data);
	}

	private function verifyNonce(): bool
	{
		$nonce = $_POST[self::NONCE_FIELD] ?? '';
		if (!is_string($nonce)) {
			return false;
		}

		$nonce = sanitize_text_field(wp_unslash($nonce));

		return (bool) wp_verify_nonce($nonce, self::NONCE_ACTION);
	}

	/**
	 * Sends a JSON success response and terminates the request
	 * (wp_send_json_success() always calls wp_die() internally).
	 *
	 * @param array<string, mixed> $data
	 */
	protected function success(array $data = []): void
	{
		wp_send_json_success($data);
	}

	/**
	 * Sends a JSON error response and terminates the request
	 * (wp_send_json_error() always calls wp_die() internally).
	 */
	protected function error(string $message, int $status = 400): void
	{
		wp_send_json_error(['message' => $message], $status);
	}
}
