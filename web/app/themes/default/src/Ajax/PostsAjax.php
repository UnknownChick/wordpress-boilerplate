<?php

declare(strict_types=1);

namespace Theme\Ajax;

use SiteToolkit\Core\AjaxController;
use SiteToolkit\Core\AjaxException;
use SiteToolkit\Services\RateLimiter;
use Theme\Contracts\Registerable;
use Theme\DTO\PostListQuery;
use Theme\Repositories\PostRepository;
use Timber\Timber;

/** Example public, read-only endpoint for searching and paginating posts. */
class PostsAjax extends AjaxController implements Registerable
{
	private const RATE_LIMIT_TTL = MINUTE_IN_SECONDS;
	private const RATE_LIMIT_MAX = 60;

	public function __construct(private PostRepository $posts, private RateLimiter $rateLimiter)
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

	/** Explicit opt-in for anonymous, read-only post searches. */
	protected function isAuthorized(): bool
	{
		return true;
	}

	protected function handle(): array
	{
		if (!$this->rateLimiter->allowCurrentClient('theme_posts', self::RATE_LIMIT_MAX, self::RATE_LIMIT_TTL)) {
			throw new AjaxException(__('Trop de requêtes, veuillez patienter avant de réessayer.', 'default'), 429);
		}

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
