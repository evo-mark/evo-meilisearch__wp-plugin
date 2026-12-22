<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class PostTypesGet extends BaseRestController
{
    protected $path = '/post-types/';
    protected $methods = 'GET';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $exclude = (array) $request->get_param('exclude');

        $types = get_post_types([
            'public'    => true,
        ], 'objects');

        foreach ($exclude as $item) {
            unset($types[$item]);
        }

        wp_send_json_success(wp_list_pluck($types, 'label', 'name'));
    }
}
