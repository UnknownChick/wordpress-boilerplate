<?php

declare(strict_types=1);

namespace Theme\Repositories;

defined('ABSPATH') || die();

use Theme\DTO\PostListQuery;
use Timber\PostQuery;
use Timber\Timber;

/** Queries content without caching a user-dependent Timber object in a transient. */
class PostRepository
{
	public function fromMainQuery(): PostQuery
	{
		return Timber::get_posts();
	}

	/**
	 * WordPress caches query results itself, including invalidation on content changes.
	 *
	 * @param array<string, mixed> $extraArgs Trusted, server-side WP_Query arguments.
	 */
	public function latest(string $postType = 'post', int $count = 5, array $extraArgs = []): PostQuery
	{
		return Timber::get_posts(array_merge($extraArgs, [
			'post_type' => $postType,
			'posts_per_page' => max(1, $count),
			'post_status' => 'publish',
			'no_found_rows' => true,
		]));
	}

	/** Only public, non-password-protected posts can be returned by this query. */
	public function publicPage(PostListQuery $query): PostQuery
	{
		$args = [
			'post_type' => 'post',
			'post_status' => 'publish',
			'has_password' => false,
			'posts_per_page' => $query->perPage,
			'paged' => $query->page,
			'ignore_sticky_posts' => true,
		];

		if ($query->category > 0) {
			$args['cat'] = $query->category;
		}

		if ($query->search !== '') {
			$args['s'] = $query->search;
		}

		return Timber::get_posts($args);
	}
}
