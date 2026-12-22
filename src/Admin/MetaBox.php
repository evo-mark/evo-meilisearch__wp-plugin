<?php

namespace EvoMark\WpMeilisearch\Admin;

use EvoMark\WpMeilisearch\Options;
use EvoMark\WpMeilisearch\Visibility;

/**
 * Adds an option to exclude a post from search to its edit screen
 */
class MetaBox
{
    private const FIELD = 'evo_meilisearch_exclude';

    public static function init(): void
    {
        add_action('add_meta_boxes', [__CLASS__, 'register']);
        add_action('save_post', [__CLASS__, 'save']);
        add_action('edit_attachment', [__CLASS__, 'save']);
    }

    public static function register($postType): void
    {
        if (!in_array($postType, Options::indexableTypes(), true)) return;

        add_meta_box('evo-meilisearch', __('Search', 'evo-meilisearch'), [__CLASS__, 'render'], $postType, 'side');
    }

    public static function render(\WP_Post $post): void
    {
        wp_nonce_field(self::FIELD . $post->ID, self::FIELD . '_nonce', false);
        printf(
            '<label><input type="checkbox" name="%s" value="1" %s> %s</label>',
            esc_attr(self::FIELD),
            checked(get_post_meta($post->ID, Visibility::EXCLUDE_META, true), '1', false),
            esc_html__('Exclude from search results', 'evo-meilisearch')
        );
    }

    public static function save($postId): void
    {
        // The nonce is for a single post, so revisions and other posts saved at the same time are left alone
        $nonce = $_POST[self::FIELD . '_nonce'] ?? '';
        if (!is_string($nonce) || !wp_verify_nonce($nonce, self::FIELD . $postId)) return;
        if (!current_user_can('edit_post', $postId)) return;

        if (empty($_POST[self::FIELD])) delete_post_meta($postId, Visibility::EXCLUDE_META);
        else update_post_meta($postId, Visibility::EXCLUDE_META, '1');
    }
}
