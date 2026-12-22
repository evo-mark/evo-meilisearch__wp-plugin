<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexSettingsGet extends BaseRestController
{
    use SendsMeilisearchErrors;

    protected $path = 'index/settings/(?P<index>\S+)';
    protected $methods = 'GET';

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $index = $this->allowedIndex($request['index']);

        $mei = Meilisearch::getInstance();
        $settings = $this->orFail($mei->get('/indexes/' . $index . '/settings'));

        wp_send_json_success([
            'status'     => 'success',
            'settings'   => $settings
        ]);
    }
}
