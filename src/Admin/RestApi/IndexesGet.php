<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\IndexName;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexesGet extends BaseRestController
{
    use SendsMeilisearchErrors;

    protected $path = 'indexes';
    protected $methods = 'GET';

    public function __construct()
    {
    }

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $mei = Meilisearch::getInstance();
        $response = $this->orFail($mei->get('/indexes', ['limit' => 1000]));

        wp_send_json_success([
            'status'     => 'success',
            'indexes'     => $this->filterResultsByPrefix($response)
        ]);
    }

    private function filterResultsByPrefix($response)
    {
        $filtered = array_filter($response->results, fn ($result) => IndexName::hasPrefix($result->uid));

        $response->total_available = count($response->results);
        $response->results = array_values($filtered);
        $response->total = count($filtered);

        return $response;
    }
}
