<?php

declare(strict_types=1);

namespace Theme\Core;

defined('ABSPATH') || die();

use InvalidArgumentException;
use Theme\Contracts\Registerable;

/** Extend this class to declare a post type, discovered on WordPress init. */
abstract class AbstractPostType implements Registerable
{
	abstract protected function key(): string;

	/** @return array<string, string> WordPress post-type labels. */
	abstract protected function labels(): array;

	/** @return array<string, mixed> Additional register_post_type options. */
	protected function options(): array
	{
		return [];
	}

	final public function register(): void
	{
		$key = $this->key();
		if ($key === '' || strlen($key) > 20 || sanitize_key($key) !== $key) {
			throw new InvalidArgumentException('A post type key must be 1–20 lowercase letters, digits, underscores or hyphens.');
		}

		register_post_type($key, array_merge([
			'public' => false,
			'show_ui' => true,
			'show_in_rest' => true,
			'supports' => ['title', 'editor', 'thumbnail'],
		], $this->options(), ['labels' => $this->labels()]));
	}
}
