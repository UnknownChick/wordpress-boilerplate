<?php

declare(strict_types=1);

namespace Theme\Services;

use Timber\Timber;
use Theme\Attributes\OnHook;
use Theme\Contracts\Registerable;
use Theme\Models\Page;
use Theme\Models\Post;
use function Env\env;

#[OnHook('after_setup_theme')]
class TimberSetup implements Registerable
{
	public function register(): void
	{
		add_filter('timber/twig/environment/options', [$this, 'twigOptions']);
		Timber::init();

		$this->registerClassMap();
		$this->registerGlobalContext();
	}

	/**
	 * @param array<string, mixed> $options
	 * @return array<string, mixed>
	 */
	public function twigOptions(array $options): array
	{
		$options['autoescape'] = 'html';
		$cacheDirectory = env('TWIG_CACHE_DIR');

		if (wp_get_environment_type() === 'production' && is_string($cacheDirectory)
			&& is_dir($cacheDirectory) && is_writable($cacheDirectory)) {
			$options['cache'] = $cacheDirectory;
		}

		return $options;
	}

	/**
	 * Map WordPress post types to custom Timber models.
	 *
	 * This ensures that Timber::get_post() / Timber::get_posts()
	 * return instances of our custom Model classes with their
	 * additional business methods.
	 */
	private function registerClassMap(): void
	{
		add_filter('timber/post/classmap', function (array $classmap): array {
			$classmap['post'] = Post::class;
			$classmap['page'] = Page::class;

			return $classmap;
		});
	}

	/**
	 * Make the site options provided by SiteToolkit available in every Twig
	 * view as `site_options`, e.g. {{ site_options.phone }}.
	 */
	private function registerGlobalContext(): void
	{
		add_filter('timber/context', function (array $context): array {
			$context['site_options'] = apply_filters('site_toolkit/site_options', []);

			return $context;
		});
	}
}
