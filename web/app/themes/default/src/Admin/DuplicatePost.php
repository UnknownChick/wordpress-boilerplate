<?php

declare(strict_types=1);

namespace Theme\Admin;

defined('ABSPATH') || die();

use Theme\Attributes\Condition;
use Theme\Contracts\Registerable;

#[Condition('is_admin')]
class DuplicatePost implements Registerable
{
	private const NONCE_ACTION  = 'duplicate_post_nonce';
	private const NONCE_KEY     = 'duplicate_nonce';
	private const ACTION        = 'duplicate_post_as_draft';
	private const SUCCESS_PARAM = 'post_duplication_created';

	public function register(): void
	{
		add_filter('post_row_actions', [$this, 'addRowAction'], 10, 2);
		add_action('admin_action_' . self::ACTION, [$this, 'handle']);
		add_action('admin_notices', [$this, 'notice']);
	}

	public function addRowAction(array $actions, \WP_Post $post): array
	{
		if (!$this->canDuplicate($post)) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg([
				'action' => self::ACTION,
				'post'   => $post->ID,
			], 'admin.php'),
			self::NONCE_ACTION . '_' . $post->ID,
			self::NONCE_KEY
		);

		$actions['duplicate'] = sprintf(
			'<a href="%s" title="%s">%s</a>',
			esc_url($url),
			esc_attr__('Dupliquer cet article', 'default'),
			esc_html__('Dupliquer', 'default')
		);

		return $actions;
	}

	public function handle(): void
	{
		$postId = isset($_GET['post']) && is_scalar($_GET['post']) ? absint($_GET['post']) : 0;
		if (!$postId) {
			wp_die(__("Aucun article à dupliquer n'a été fourni.", 'default'));
		}

		$nonce = $_GET[self::NONCE_KEY] ?? '';
		if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), self::NONCE_ACTION . '_' . $postId)) {
			wp_die(__('Nonce invalide.', 'default'));
		}

		$post   = get_post($postId);

		if (!$post) {
			wp_die(__("Impossible de trouver l'article original.", 'default'));
		}

		if (!$this->canDuplicate($post)) {
			wp_die(__("Vous n'êtes pas autorisé à dupliquer cet article.", 'default'));
		}

		$newPostId = wp_insert_post([
			'comment_status' => $post->comment_status,
			'ping_status'    => $post->ping_status,
			'post_author'    => wp_get_current_user()->ID,
			'post_content'   => $post->post_content,
			'post_excerpt'   => $post->post_excerpt,
			'post_name'      => $post->post_name,
			'post_parent'    => $post->post_parent,
			'post_password'  => $post->post_password,
			'post_status'    => 'draft',
			'post_title'     => $post->post_title,
			'post_type'      => $post->post_type,
			'to_ping'        => $post->to_ping,
			'menu_order'     => $post->menu_order,
		], true);

		if (is_wp_error($newPostId) || !$newPostId) {
			wp_die(__("La création de l'article a échoué.", 'default'));
		}

		$this->copyTaxonomies($postId, $newPostId, $post);
		$this->copyMeta($postId, $newPostId);

		wp_safe_redirect(add_query_arg([
			'post_type' => get_post_type($post) !== 'post' ? get_post_type($post) : false,
			'saved'     => self::SUCCESS_PARAM,
		], admin_url('edit.php')));

		exit;
	}

	public function notice(): void
	{
		$screen = get_current_screen();
		if (!$screen || $screen->base !== 'edit') {
			return;
		}

		if (isset($_GET['saved']) && $_GET['saved'] === self::SUCCESS_PARAM) {
			echo '<div class="notice notice-success is-dismissible"><p>'
				. esc_html__("Copie de l'article créée.", 'default')
				. '</p></div>';
		}
	}

	private function canDuplicate(\WP_Post $post): bool
	{
		$type = get_post_type_object($post->post_type);

		return $type !== null
			&& current_user_can('edit_post', $post->ID)
			&& current_user_can($type->cap->create_posts);
	}

	private function copyTaxonomies(int $postId, int $newPostId, \WP_Post $post): void
	{
		$taxonomies = get_object_taxonomies(get_post_type($post));

		foreach ($taxonomies as $taxonomy) {
			$terms = wp_get_object_terms($postId, $taxonomy, ['fields' => 'slugs']);
			if (!is_wp_error($terms)) {
				wp_set_object_terms($newPostId, $terms, $taxonomy);
			}
		}
	}

	private function copyMeta(int $postId, int $newPostId): void
	{
		$metas = get_post_meta($postId);

		foreach ($metas as $key => $values) {
			if (in_array($key, ['_wp_old_slug', '_wp_old_date', '_edit_lock', '_edit_last', '_wp_trash_meta_status', '_wp_trash_meta_time'], true)) {
				continue;
			}

			foreach ($values as $value) {
				add_post_meta($newPostId, $key, maybe_unserialize($value));
			}
		}
	}
}
