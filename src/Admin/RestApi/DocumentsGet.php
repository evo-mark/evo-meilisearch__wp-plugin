<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class DocumentsGet extends BaseRestController
{
    use SendsMeilisearchErrors;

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
        $index = $this->allowedIndex($request['index']);
        $limit =  $request->get_param('limit');
        $offset =  $request->get_param('offset');

        $mei = Meilisearch::getInstance();
        $response = $this->orFail($mei->get('/indexes/' . $index . "/documents", ['limit' => $limit ?? 10, 'offset' => $offset ?? 0]));

        wp_send_json_success([
            'status'     => 'success',
            'documents'     => $response
        ]);
    }
}
