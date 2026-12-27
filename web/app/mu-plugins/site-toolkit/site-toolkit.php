<?php
/**
 * Plugin Name: Site Toolkit
 * Description: Business services shared by WordPress themes.
 * Version: 1.0.0
 */

defined('ABSPATH') || die();

require_once dirname(__DIR__, 4) . '/vendor/autoload.php';

\SiteToolkit\Plugin::boot();
