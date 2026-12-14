<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

use Twig\Environment;
use Twig\TwigFunction;
use Theme\Contracts\Registerable;

class TwigExtensions implements Registerable
{
	public function register(): void
	{
		add_filter('timber/twig', [$this, 'addFunctions']);
	}

	public function addFunctions(Environment $twig): Environment
	{
		$twig->addFunction(new TwigFunction('asset', [$this, 'asset']));

		return $twig;
	}

	public function asset(string $path): string
	{
		$path = ltrim($path, '/');
		if ($path === '' || str_contains($path, '..') || str_contains($path, ':')
			|| str_contains($path, '\\') || str_contains($path, '%')) {
			return '';
		}

		// Static files remain in assets/; files imported by JS/CSS use Vite's manifest.
		return get_theme_file_uri('assets/' . $path);
	}
}
