<?php

declare(strict_types=1);

namespace Theme\Services;

defined('ABSPATH') || die();

/** Optional maintenance; nothing is registered or deleted automatically. */
class DatabaseOptimizer
{
	public function deleteExpiredTransients(): void
	{
		// Let WordPress handle its own transient storage and object-cache rules.
		delete_expired_transients();
	}
}
