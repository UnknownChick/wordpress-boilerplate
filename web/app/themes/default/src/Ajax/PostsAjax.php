<?php

declare(strict_types=1);

namespace Theme\Ajax;

defined('ABSPATH') || die();

use Theme\Core\AjaxController;
use Theme\DTO\PostListQuery;
use Theme\Repositories\PostRepository;
use Timber\Timber;

/** Example public, read-only endpoint for searching and paginating posts. */
class PostsAjax extends AjaxController
{
	public function __construct(private PostRepository $posts)
	{
	}

	protected function action(): string
	{
		return 'theme_posts';
	}

	protected function isPublic(): bool
	{
		return true;
	}

	protected function handle(): array
	{
		$query = PostListQuery::fromRequest($_POST);
		$posts = $this->posts->publicPage($query);
		$wpQuery = $posts->query();

		return [
			'html' => Timber::compile('partials/post-list-items.twig', ['posts' => $posts]),
			'page' => $query->page,
			'pages' => $wpQuery ? (int) $wpQuery->max_num_pages : 0,
			'total' => (int) $posts->found_posts,
		];
	}
}
