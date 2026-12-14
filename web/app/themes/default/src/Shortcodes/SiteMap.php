<?php

declare(strict_types=1);

namespace Theme\Shortcodes;

defined('ABSPATH') || die();

use WP_Post_Type;
use Theme\Contracts\Registerable;

class SiteMap implements Registerable
{
	public function register(): void
	{
		add_shortcode('site_map', [$this, 'generateShortcode']);
	}

	/**
	 * Generates a site map.
	 *
	 * @param array $atts An array of attributes for the site map.
	 * @return string The generated site map HTML.
	 */
	public function generateShortcode(array $atts = []): string
	{
		if (!isset($atts['type']) || !is_string($atts['type'])) {
			return '';
		}

		$type = sanitize_key($atts['type']);
		// Preserve the original complete sitemap by default. Large sites can
		// explicitly cap this query with the shortcode's limit attribute.
		$limit = isset($atts['limit']) && is_scalar($atts['limit'])
			? max(1, min(500, absint($atts['limit'])))
			: -1;

		$post_types = get_post_types([
			'public' => true
		], 'objects');

		$output = '';

		if (isset($post_types[$type])) {
			$items = get_posts([
				'post_type' => $type,
				'posts_per_page' => $limit,
				'orderby' => 'title',
				'order' => 'ASC',
				'post_status' => 'publish',
				'has_password' => false,
			]);

			if (!empty($items)) {
				$output = $this->generatePostTypeList(
					$post_types[$type],
					$items
				);
			}
		}

		return $output;
	}

	/**
	 * Generates a list of posts for a given post type
	 *
	 * @param WP_Post_Type $post_type
	 * @param array $items
	 * @return string The generated list of posts
	 */
	private function generatePostTypeList(WP_Post_Type $post_type, array $items): string
	{
		$html = '<article>';
		$html .= '<h2>' . esc_html($post_type->labels->name) . '</h2>';
		$html .= '<ul>';

		foreach ($items as $item) {
			$html .= '<li>';
			$html .= '<a href="' . esc_url(get_permalink($item->ID)) . '">';
			$html .= esc_html($item->post_title);
			$html .= '</a></li>';
		}

		$html .= '</ul></article>';

		return $html;
	}
}
