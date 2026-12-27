<?php

defined('ABSPATH') || die();

use Theme\Controllers\ContactController;
use Theme\Core\AbstractController;

AbstractController::dispatch(ContactController::class);
