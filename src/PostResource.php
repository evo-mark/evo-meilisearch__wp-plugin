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

        return apply_filters('scw-meilisearch_post-object', [
            'id' => $post->ID,
            'slug' => $post->post_name,
            'title' => $post->post_title,
            'categories' => wp_get_post_categories($post->ID, ['fields' => 'names']),
            'tags' => wp_get_post_tags($post->ID, ['fields' => 'names']),
            'type' => $post->post_type,
            'excerpt' => $post->post_excerpt,
            'content' => wp_strip_all_tags(apply_filters('the_content', get_the_content(null, false, $post->ID)), true),
            'author' => get_the_author_meta('display_name', $post->post_author),
            'thumbnail' => $post->post_type === 'attachment'
                ? wp_get_attachment_image_url($post->ID, 'medium')
                : get_the_post_thumbnail_url($post, 'medium'),
            'pl' => get_the_permalink($post),
            'created_at' => $post->post_date_gmt,
            'updated_at' => $post->post_modified_gmt,
        ]);
    }
}
