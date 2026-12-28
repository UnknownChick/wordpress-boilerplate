<?php

defined('ABSPATH') || die();

use Theme\Controllers\SingleController;
use Theme\Core\AbstractController;

AbstractController::dispatch(SingleController::class);
