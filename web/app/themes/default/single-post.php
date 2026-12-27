<?php

defined('ABSPATH') || die();

use Theme\Controllers\SinglePostController;
use Theme\Core\AbstractController;

AbstractController::dispatch(SinglePostController::class);
