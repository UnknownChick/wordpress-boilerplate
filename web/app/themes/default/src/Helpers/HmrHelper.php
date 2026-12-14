<?php

declare(strict_types=1);

namespace Theme\Helpers;

defined('ABSPATH') || die();

use function Env\env;

class HmrHelper
{
	public function getViteDevServerAddress(): string
	{
		return rtrim((string) (env('VITE_DEV_SERVER') ?: ''), '/');
	}

	/** Never load development scripts on staging or production. */
	public function isHMRAvailable(): bool
	{
		$url = $this->getViteDevServerAddress();
		$scheme = parse_url($url, PHP_URL_SCHEME);

		return in_array(wp_get_environment_type(), ['local', 'development'], true)
			&& filter_var($url, FILTER_VALIDATE_URL) !== false
			&& in_array($scheme, ['http', 'https'], true);
	}
}
