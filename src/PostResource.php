<?php

namespace EvoMark\WpMeilisearch;

class PostResource
{
    public static function single($post)
    {
        return self::resource($post);
    }

    public static function collection($posts)
    {
        return array_map(fn ($post) => self::resource($post), $posts);
    }

    public static function resource(int|\WP_Post $post)
    {
        if (is_int($post)) $post = get_post($post);

        $resource = [
            'id' => $post->ID,
            'slug' => $post->post_name,
            'title' => $post->post_title,
            'categories' => wp_get_post_categories($post->ID, ['fields' => 'names']),
            'tags' => wp_get_post_tags($post->ID, ['fields' => 'names']),
            'type' => $post->post_type,
            'excerpt' => $post->post_excerpt,
            'content' => self::getContent($post),
            'author' => get_the_author_meta('display_name', $post->post_author),
            'thumbnail' => $post->post_type === 'attachment'
                ? wp_get_attachment_image_url($post->ID, 'medium')
                : get_the_post_thumbnail_url($post, 'medium'),
            'pl' => get_the_permalink($post),
            'created_at' => $post->post_date_gmt,
            'updated_at' => $post->post_modified_gmt,
        ];

        foreach (Options::customFields() as $key) $resource['fields'][$key] = self::getField($post, $key);
        foreach (Options::taxonomies() as $taxonomy) {
            if (!is_object_in_taxonomy($post->post_type, $taxonomy)) continue;
            $resource['taxonomies'][$taxonomy] = wp_get_object_terms($post->ID, $taxonomy, ['fields' => 'names']);
        }

        return apply_filters('scw-meilisearch_post-object', $resource, $post);
    }

    /**
     * Get all of a post's content, including anything after a "More" tag or page break
     */
    private static function getContent(\WP_Post $post): string
    {
        // Shortcodes and blocks expect to be used on the current post
        $previous = $GLOBALS['post'] ?? null;
        $GLOBALS['post'] = $post;
        setup_postdata($post);

        try {
            return wp_strip_all_tags(apply_filters('the_content', $post->post_content), true);
        } finally {
            $GLOBALS['post'] = $previous;
            if ($previous) setup_postdata($previous);
        }
    }

    /**
     * @return mixed Null if the post doesn't have the field, or an array if it has more than one value
     */
    private static function getField(\WP_Post $post, string $key)
    {
        $values = array_map([__CLASS__, 'formatValue'], get_post_meta($post->ID, $key));

        return count($values) > 1 ? $values : ($values[0] ?? null);
    }

    private static function formatValue($value)
    {
        if (is_array($value)) return array_map([__CLASS__, 'formatValue'], $value);
        if (is_object($value)) return null;
        if (!is_string($value)) return $value;

        // Meta is stored as text, but Meilisearch can only sort and compare numbers. Codes such as "007" are left alone
        if (strlen($value) <= 15 && preg_match('/^-?(0|[1-9]\d*)(\.\d+)?$/D', $value)) return $value + 0;

        return wp_strip_all_tags($value, true);
    }
}
