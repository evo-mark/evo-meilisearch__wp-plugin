<?php

namespace ScwMeilisearch\Admin\RestApi;

use WP_REST_Request;
use ScwMeilisearch\Meilisearch;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexSettingsGet extends BaseRestController
{
    protected $path = 'index/settings/(?P<index>\S+)';
    protected $methods = 'GET';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $index = (string) $request['index'];

        $mei = Meilisearch::getInstance();
        $settings = $mei->get('/indexes/' . $index . '/settings');

        wp_send_json_success([
            'status'     => 'success',
            'settings'   => $settings
        ]);
    }
}
