<?php

namespace ScwMeilisearch\Admin\RestApi;

use WP_REST_Request;
use ScwMeilisearch\Meilisearch;
use ScwMeilisearch\PostResource;
use Meilisearch\Contracts\IndexesQuery;
use GuzzleHttp\Client as GuzzleHttpClient;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class DocumentsPost extends BaseRestController
{
    protected $path = 'indexes/(?P<index>\S+)/documents';
    protected $methods = 'POST';

    public function __construct()
    {
    }

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $index = (string) $request['index'];
        $prefix =  get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'index_prefix');
        $postType = str_replace($prefix, "", $index);
        $postType = $postType === 'all' ?
            get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'indexable_types')
            : $postType;


        $mei = Meilisearch::getInstance();
        $mei->delete('indexes/' . $index . '/documents');

        $posts = get_posts(array(
            'post_type' => $postType,
            'post_status' => 'publish',
            'numberposts' => -1,
        ));

        $payload = PostResource::collection($posts);
        $mei->post('indexes/' . $index . '/documents?primaryKey=id', $payload);

        wp_send_json_success([
            'status'     => 'success',
            'payload'    => $payload
        ]);
    }

    /* public function makeCollection($posts)
    {
        $json = [];
        foreach ($posts as $post) {
            $json[] = apply_filters('scw-meilisearch_post-object', [
                'id' => $post->ID,
                'slug' => $post->post_name,
                'title' => $post->post_title,
                'categories' => wp_get_post_categories($post->ID, ['fields' => 'names']),
                'tags' => wp_get_post_tags($post->ID, ['fields' => 'names']),
                'type' => $post->post_type,
                'excerpt' => $post->post_excerpt,
                'content' => apply_filters('the_content', get_the_content($post->ID)),
                'author' => get_the_author_meta('display_name', $post->post_author),
                'thumbnail' => get_the_post_thumbnail_url($post, 'medium'),
                'pl' => get_the_permalink($post),
                'created_at' => $post->post_date_gmt,
                'updated_at' => $post->post_modified_gmt,
            ], $post);
        }
        return $json;
    } */
}
