<?php

declare(strict_types=1);

use Theme\Core\Container;
use Theme\Helpers\HmrHelper;
use Theme\Repositories\PostRepository;
use Theme\Services\AssetManifest;

// Classes are autowired by default. Declare shared services and interface
// bindings here when their lifetime or implementation matters.
return static function (Container $container): void {
	foreach ([HmrHelper::class, AssetManifest::class, PostRepository::class] as $service) {
		$container->singleton($service, $service);
	}
};
