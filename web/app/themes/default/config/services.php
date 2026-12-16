<?php

declare(strict_types=1);

use Theme\Core\Container;
use Theme\Helpers\HmrHelper;
use Theme\Repositories\PostRepository;
use Theme\Repositories\SiteOptionsRepository;
use Theme\Services\AssetManifest;
use Theme\Services\Cache;

// Classes are autowired by default. Declare shared services and interface
// bindings here when their lifetime or implementation matters.
return static function (Container $container): void {
	foreach ([Cache::class, HmrHelper::class, AssetManifest::class, PostRepository::class, SiteOptionsRepository::class] as $service) {
		$container->singleton($service, $service);
	}
};
