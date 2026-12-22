<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\Status;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class StatusGet extends BaseRestController
{
    protected $path = 'status';
    protected $methods = 'GET';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        wp_send_json_success(Status::get());
    }
}
