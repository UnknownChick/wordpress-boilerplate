<?php

defined('ABSPATH') || die();

use Timber\Timber;

$context = Timber::context();

Timber::render('layouts/footer.twig', $context);
