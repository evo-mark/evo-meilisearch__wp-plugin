<?php

namespace ScwMeilisearch\Admin\RestApi;

use WP_REST_Request;
use ScwMeilisearch\Meilisearch;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexesDelete extends BaseRestController
{
    protected $path = 'indexes/(?P<index>\S+)';
    protected $methods = 'DELETE';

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

        $mei = Meilisearch::getInstance();
        $mei->delete('/indexes/' . $index);

        wp_send_json_success([
            'status'     => 'success',
        ]);
    }
}
