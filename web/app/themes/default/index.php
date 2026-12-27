<?php

defined('ABSPATH') || die();

use Theme\Controllers\IndexController;
use Theme\Core\AbstractController;

AbstractController::dispatch(IndexController::class);
