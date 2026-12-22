<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexSettingsPatch extends BaseRestController
{
    use SendsMeilisearchErrors;

    protected $path = 'index/settings';
    protected $methods = 'PATCH';
    protected $rules = [
        'index' => ['required', 'string'],
        'settings' => ['required', 'array']
    ];

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $validated = $this->validated();
        $index = $this->allowedIndex($validated['index']);

        // Empty JSON objects are decoded as empty arrays, which Meilisearch rejects for these settings
        foreach (['synonyms', 'embedders'] as $key) {
            if (($validated['settings'][$key] ?? null) === []) {
                $validated['settings'][$key] = (object) [];
            }
        }

        $mei = Meilisearch::getInstance();
        $response = $this->orFail($mei->patch('/indexes/' . $index . '/settings', $validated['settings']));

        wp_send_json_success([
            'status'     => 'success',
            'completed'  => $this->orFail($mei->waitForTasks([$response])),
            'message'    => $response
        ]);
    }
}
