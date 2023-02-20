<?php

namespace ScwMeilisearch\Admin\RestApi;

use WP_REST_Request;
use ScwMeilisearch\Meilisearch;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexesPut extends BaseRestController
{
    protected $path = 'indexes';
    protected $methods = 'PUT';

    public function __construct()
    {
    }

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $prefix =  get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'index_prefix');
        $types =  get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'indexable_types');

        $mei = Meilisearch::getInstance();
        $response = $mei->get('/indexes');
        $results = $this->filterResultsByPrefix($response, $prefix);

        foreach ($types as $type) {
            $indexName = $prefix . $type;
            $existing = array_search($indexName, array_column($results, 'uid'));
            if (empty($existing)) $this->createIndex($indexName);
        }

        wp_send_json_success([
            'status'     => 'success',
            'indexes'     => $results
        ]);
    }

    private function filterResultsByPrefix($response, $prefix)
    {
        $filtered = $prefix ? array_filter($response->results, function ($result) use ($prefix) {
            return preg_match("/^" . $prefix . "/", $result->uid);
        }) : $response->results;

        return $filtered;
    }

    private function createIndex($name)
    {
        $mei = Meilisearch::getInstance();
        $response = $mei->post('/indexes', [
            'uid' => $name,
            'primaryKey' => 'id'
        ]);
        return $response;
    }
}
