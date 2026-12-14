<?php

declare(strict_types=1);

namespace Theme\Core;

defined('ABSPATH') || die();

class Theme
{
	public function __construct(private Container $container)
	{
	}

	/**
	 * Recursively discover and boot all Registerable classes in src/
	 */
	public function boot(): void
	{
		$configure = require get_template_directory() . '/config/services.php';
		$configure($this->container);

		$classes = ClassDiscovery::find(
			get_template_directory() . '/src',
			'Theme'
		);

		foreach ($classes as $class) {
			ClassDiscovery::boot($class, $this->container);
		}
	}
}
