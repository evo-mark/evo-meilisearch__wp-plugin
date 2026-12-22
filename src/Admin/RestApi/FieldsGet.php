<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\Options;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class FieldsGet extends BaseRestController
{
    protected $path = 'fields';
    protected $methods = 'GET';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        global $wpdb;

        // Keys starting with an underscore are internal, so aren't suggested, but can still be entered by hand
        $keys = $wpdb->get_col("SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key NOT LIKE '\\_%' ORDER BY meta_key LIMIT 500");

        $taxonomies = get_taxonomies(['public' => true], 'objects');
        unset($taxonomies['category'], $taxonomies['post_tag'], $taxonomies['post_format']);

        wp_send_json_success([
            'custom_fields' => array_values(array_unique(array_merge($keys, Options::customFields()))),
            'taxonomies' => (object) wp_list_pluck($taxonomies, 'label', 'name')
        ]);
    }
}
