<?php

declare(strict_types=1);

namespace Theme\Controllers;

defined('ABSPATH') || die();

use Theme\Core\AbstractController;
use Theme\Repositories\PostRepository;

class SearchController extends AbstractController
{
	public function __construct(private PostRepository $posts)
	{
	}

	public function view(): string
	{
		return 'base/search.twig';
	}

	protected function data(): array
	{
		return [
			'query' => get_search_query(),
			'posts' => $this->posts->fromMainQuery(),
		];
	}
}
