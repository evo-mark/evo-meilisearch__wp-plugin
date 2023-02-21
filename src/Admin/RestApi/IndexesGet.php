<?php

namespace ScwMeilisearch\Admin\RestApi;

use GuzzleHttp\Client as GuzzleHttpClient;
use WP_REST_Request;
use ScwMeilisearch\Meilisearch;
use Meilisearch\Contracts\IndexesQuery;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexesGet extends BaseRestController
{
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
        $response = $mei->get('/indexes');

        if ($response->status === 'failed') {
            wp_send_json_error($response->payload, $response->responseCode);
        }

        wp_send_json_success([
            'status'     => 'success',
            'indexes'     => $this->filterResultsByPrefix($response)
        ]);
    }

    private function filterResultsByPrefix($response)
    {
        $prefix =  get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'index_prefix');
        $filtered = $prefix ? array_filter($response->results, function ($result) use ($prefix) {
            return preg_match("/^" . $prefix . "/", $result->uid);
        }) : $response->results;

        $response->total_available = count($response->results);
        $response->results = array_values($filtered);
        $response->total = count($filtered);

        return $response;
    }
}
