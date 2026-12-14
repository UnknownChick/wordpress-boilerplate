<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

use Theme\Contracts\Registerable;
use Theme\Core\AjaxController;
use Theme\Helpers\HmrHelper;

class AssetManager implements Registerable
{
	private const ENTRY = 'resources/js/app.js';

	public function __construct(private HmrHelper $hmr, private AssetManifest $manifest)
	{
	}

	public function register(): void
	{
		add_action('wp_enqueue_scripts', [$this, 'enqueue']);
		add_action('wp_head', [$this, 'localizeAjax'], 1);
	}

	public function enqueue(): void
	{
		if ($this->hmr->isHMRAvailable()) {
			$baseUrl = $this->hmr->getViteDevServerAddress();
			wp_enqueue_script_module('theme-vite-client', $baseUrl . '/@vite/client', [], null);
			wp_enqueue_script_module('theme-app', $baseUrl . '/' . self::ENTRY, [], null);
			return;
		}

		$entry = $this->manifest->entry(self::ENTRY);
		if (!$entry || empty($entry['file'])) {
			if (defined('WP_DEBUG') && WP_DEBUG) {
				error_log('Theme assets are missing. Run pnpm build in web/app/themes/default.');
			}
			return;
		}

		foreach ($this->manifest->styles(self::ENTRY) as $index => $file) {
			wp_enqueue_style('theme-app-' . $index, get_theme_file_uri('dist/' . $file), [], null);
		}

		wp_enqueue_script_module('theme-app', get_theme_file_uri('dist/' . $entry['file']), [], null);
	}

	public function localizeAjax(): void
	{
		$config = wp_json_encode([
			'url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce(AjaxController::NONCE_ACTION),
		], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		printf('<script>window.themeAjax = %s;</script>' . "\n", $config ?: '{}');
	}
}
