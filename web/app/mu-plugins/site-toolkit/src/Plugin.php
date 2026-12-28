<?php

declare(strict_types=1);

namespace SiteToolkit;

use SiteToolkit\Admin\Admin;
use SiteToolkit\Admin\DuplicatePost;
use SiteToolkit\Ajax\ContactFormAjax;
use SiteToolkit\DTO\SiteOptionsDTO;
use SiteToolkit\Fields\Admin\PageOptionsFields;
use SiteToolkit\Repositories\SiteOptionsRepository;
use SiteToolkit\Services\Cache;
use SiteToolkit\Services\MailService;
use SiteToolkit\Services\PerformanceOptimizer;
use SiteToolkit\Services\RateLimiter;
use SiteToolkit\Services\Security;

final class Plugin
{
	public static function boot(): void
	{
		$cache = new Cache();
		$siteOptions = new SiteOptionsRepository($cache);
		$rateLimiter = new RateLimiter();
		$contactForm = new ContactFormAjax($siteOptions, $rateLimiter);
		$fields = new PageOptionsFields();
		$admin = new Admin();
		$duplicatePost = new DuplicatePost();
		$mailService = new MailService();
		$security = new Security();
		$performanceOptimizer = new PerformanceOptimizer();

		add_action('after_setup_theme', [$fields, 'register']);
		add_action('init', [$admin, 'register']);
		add_action('init', [$duplicatePost, 'register']);
		add_action('init', [$contactForm, 'register']);
		add_action('init', [$siteOptions, 'register']);
		add_action('init', [$mailService, 'register']);
		add_action('init', [$security, 'register']);
		add_action('init', [$performanceOptimizer, 'register']);

		add_filter('site_toolkit/site_options', static function () use ($siteOptions): SiteOptionsDTO {
			return $siteOptions->get();
		});
	}
}
