<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\ModelSync;
use EvoMark\WpMeilisearch\RetryQueue;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class RetryPost extends BaseRestController
{
    protected $path = 'retry';
    protected $methods = 'POST';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        wp_send_json_success([
            'remaining' => ModelSync::retryNow(),
            'error' => RetryQueue::lastError()
        ]);
    }
}
