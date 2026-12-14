<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

use Theme\Attributes\OnHook;
use Theme\Contracts\Registerable;

#[OnHook('after_setup_theme')]
class ThemeSetup implements Registerable
{
	public function register(): void
	{
		$this->themeSupport();
		$this->registerMenus();
	}

	private function themeSupport(): void
	{
		add_theme_support('title-tag');
		add_theme_support('post-thumbnails');
		add_theme_support('custom-logo');
		add_theme_support('menus');
		add_theme_support('html5', [
			'search-form',
			'gallery',
			'caption',
		]);
	}

	private function registerMenus(): void
	{
		register_nav_menus([
			'main'   => __('Main', 'default'),
			'legals' => __('Legals', 'default'),
		]);
	}
}
