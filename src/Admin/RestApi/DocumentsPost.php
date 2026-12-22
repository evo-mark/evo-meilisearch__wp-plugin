<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\IndexName;
use EvoMark\WpMeilisearch\IndexSync;
use EvoMark\WpMeilisearch\Options;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class DocumentsPost extends BaseRestController
{
    use SendsMeilisearchErrors;

    protected $path = 'indexes/(?P<index>\S+)/documents';
    protected $methods = 'POST';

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
        $type = IndexName::toType($index);

        if ($type === null) {
            wp_send_json_error(['message' => 'This index does not belong to a post type on this site'], 400);
        }

        if (!in_array($type, Options::indexableTypes(), true)) {
            wp_send_json_error(['message' => 'This post type is not selected for indexing'], 400);
        }

        wp_send_json_success([
            'syncs' => array_map([IndexSync::class, 'summarise'], IndexSync::startInBackground([$type]))
        ]);
    }
}
