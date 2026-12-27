<?php

declare(strict_types=1);

namespace Theme\Controllers;

use Theme\Core\AbstractController;

class FrontPageController extends AbstractController
{
	public function view(): string
	{
		return is_page() ? 'base/page.twig' : 'base/index.twig';
	}
}
