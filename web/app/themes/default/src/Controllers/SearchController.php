<?php

declare(strict_types=1);

namespace Theme\Controllers;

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
			'query' => get_search_query(false),
			'posts' => $this->posts->fromMainQuery(),
		];
	}
}
