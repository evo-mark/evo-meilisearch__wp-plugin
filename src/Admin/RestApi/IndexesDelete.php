<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexesDelete extends BaseRestController
{
    use SendsMeilisearchErrors;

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
        $this->orFail($mei->delete('/indexes/' . $index));

        wp_send_json_success([
            'status'     => 'success',
        ]);
    }
}
