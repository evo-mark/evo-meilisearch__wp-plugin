<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\IndexSync;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Options;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class SyncPost extends BaseRestController
{
    protected $path = 'sync';
    protected $methods = 'POST';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        if (!Meilisearch::getInstance()->isConfigured()) {
            wp_send_json_error(['message' => 'Please set your Meilisearch URL'], 400);
        }

        wp_send_json_success([
            'syncs' => array_map([IndexSync::class, 'summarise'], IndexSync::startInBackground(Options::indexableTypes()))
        ]);
    }
}
