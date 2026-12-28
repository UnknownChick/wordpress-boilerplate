<?php

defined('ABSPATH') || die();

use Theme\Controllers\ErrorController;
use Theme\Core\AbstractController;

AbstractController::dispatch(ErrorController::class);
