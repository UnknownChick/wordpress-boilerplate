<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

/** Reads Vite's production manifest once per request. */
class AssetManifest
{
	private ?array $manifest = null;

	/** @return array<string, mixed>|null */
	public function entry(string $key): ?array
	{
		if ($this->manifest === null) {
			$file = get_theme_file_path('dist/.vite/manifest.json');
			$contents = is_readable($file) ? file_get_contents($file) : false;
			$manifest = $contents !== false ? json_decode($contents, true) : null;
			$this->manifest = is_array($manifest) ? $manifest : [];
		}

		$entry = $this->manifest[$key] ?? null;

		return is_array($entry) ? $entry : null;
	}

	/** @return array<int, string> Styles for the entry and its static imports. */
	public function styles(string $key): array
	{
		$visited = [];
		$styles = [];
		$this->collectStyles($key, $visited, $styles);

		return array_values(array_unique($styles));
	}

	private function collectStyles(string $key, array &$visited, array &$styles): void
	{
		if (isset($visited[$key])) {
			return;
		}

		$visited[$key] = true;
		$entry = $this->entry($key);

		foreach ($entry['imports'] ?? [] as $import) {
			$this->collectStyles($import, $visited, $styles);
		}

		foreach ($entry['css'] ?? [] as $css) {
			$styles[] = $css;
		}
	}
}
