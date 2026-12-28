<?php

defined('ABSPATH') || die();

use Theme\Controllers\FrontPageController;
use Theme\Core\AbstractController;

AbstractController::dispatch(FrontPageController::class);
