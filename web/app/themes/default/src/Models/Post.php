<?php

declare(strict_types=1);

namespace Theme\Models;

defined('ABSPATH') || die();

use Timber\Post as TimberPost;

/**
 * Base Post model.
 *
 * Extend Timber\Post with custom methods shared across all post types.
 * Register this class map in TimberSetup so Timber uses it automatically.
 */
class Post extends TimberPost
{
	/**
	 * Get the reading time in minutes.
	 */
	public function readingTime(int $wordsPerMinute = 200): int
	{
		$content = wp_strip_all_tags($this->post_content);
		$wordCount = preg_match_all('/[\p{L}\p{N}]+(?:[\x{2019}\x27-][\p{L}\p{N}]+)*/u', $content);

		return max(1, (int) ceil(($wordCount ?: 0) / max(1, $wordsPerMinute)));
	}

	/**
	 * Get the post excerpt, with a fallback to truncated content.
	 */
	public function summary(int $length = 160): string
	{
		if (post_password_required($this->ID)) {
			return '';
		}

		if ($this->post_excerpt) {
			return wp_strip_all_tags($this->post_excerpt);
		}

		$content = wp_strip_all_tags(strip_shortcodes($this->post_content));
		$length = max(0, $length);

		$contentLength = function_exists('mb_strlen') ? mb_strlen($content) : strlen($content);

		return $contentLength > $length
			? (function_exists('mb_substr') ? mb_substr($content, 0, $length) : substr($content, 0, $length)) . '…'
			: $content;
	}

	/**
	 * Check if the post has a featured image.
	 */
	public function hasThumbnail(): bool
	{
		return (bool) $this->thumbnail();
	}
}
