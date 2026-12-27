<?php

defined('ABSPATH') || die();

use Theme\Controllers\PageController;
use Theme\Core\AbstractController;

AbstractController::dispatch(PageController::class);
