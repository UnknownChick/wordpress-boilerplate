<?php

defined('ABSPATH') || die();

use Theme\Controllers\ArchiveController;
use Theme\Core\AbstractController;

AbstractController::dispatch(ArchiveController::class);
