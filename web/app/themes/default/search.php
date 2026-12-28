<?php

defined('ABSPATH') || die();

use Theme\Controllers\SearchController;
use Theme\Core\AbstractController;

AbstractController::dispatch(SearchController::class);
