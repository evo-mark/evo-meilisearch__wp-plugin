<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\IndexSync;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class SyncGet extends BaseRestController
{
    protected $path = 'sync';
    protected $methods = 'GET';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        IndexSync::help();

        wp_send_json_success([
            'syncs' => array_map([IndexSync::class, 'summarise'], IndexSync::all())
        ]);
    }
}
