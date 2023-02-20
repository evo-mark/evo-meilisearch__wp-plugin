<?php

namespace ScwMeilisearch\Admin\RestApi;

use GuzzleHttp\Client as GuzzleHttpClient;
use WP_REST_Request;
use ScwMeilisearch\Meilisearch;
use Meilisearch\Contracts\IndexesQuery;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class DocumentsGet extends BaseRestController
{
    protected $path = 'indexes/(?P<index>\S+)/documents';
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
        $index = (string) $request['index'];
        $limit =  $request->get_param('limit');
        $offset =  $request->get_param('offset');

        $mei = Meilisearch::getInstance();
        $response = $mei->get('/indexes/' . $index . "/documents", ['limit' => $limit ?? 10, 'offset' => $offset ?? 0]);

        wp_send_json_success([
            'status'     => 'success',
            'documents'     => $response
        ]);
    }
}
