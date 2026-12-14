<?php

declare(strict_types=1);

namespace Theme\DTO;

defined('ABSPATH') || die();

/** The only query parameters accepted from the public posts endpoint. */
final class PostListQuery
{
	public readonly int $page;
	public readonly int $perPage;
	public readonly int $category;
	public readonly string $search;

	public function __construct(int $page = 1, int $perPage = 6, int $category = 0, string $search = '')
	{
		$this->page = max(1, min(1000, $page));
		$this->perPage = max(1, min(20, $perPage));
		$this->category = max(0, $category);
		$this->search = function_exists('mb_substr') ? mb_substr($search, 0, 100) : substr($search, 0, 100);
	}

	/** @param array<string, mixed> $data Slashed WordPress request data. */
	public static function fromRequest(array $data): self
	{
		$search = $data['search'] ?? '';
		$search = is_string($search) ? sanitize_text_field(wp_unslash($search)) : '';

		return new self(
			page: self::integer($data['page'] ?? 1, 1),
			perPage: self::integer($data['per_page'] ?? 6, 6),
			category: self::integer($data['category'] ?? 0, 0),
			search: $search,
		);
	}

	private static function integer(mixed $value, int $default): int
	{
		if (!is_int($value) && (!is_string($value) || !ctype_digit($value))) {
			return $default;
		}

		return (int) $value;
	}
}
