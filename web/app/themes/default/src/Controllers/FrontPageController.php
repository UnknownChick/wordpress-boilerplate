<?php

declare(strict_types=1);

namespace Theme\Controllers;

defined('ABSPATH') || die();

use Theme\Core\AbstractController;
use Theme\DTO\PostListQuery;
use Theme\Repositories\PostRepository;

class FrontPageController extends AbstractController
{
	public function __construct(private PostRepository $posts)
	{
	}

	public function view(): string
	{
		return 'pages/home.twig';
	}

	protected function data(): array
	{
		$latestPosts = $this->posts->publicPage(new PostListQuery(perPage: 3));

		return [
			'latest_posts' => $latestPosts,
			'latest_posts_pages' => $latestPosts->query()?->max_num_pages ?? 0,
		];
	}
}
