<?php

namespace ScwMeilisearch\Admin\RestApi;

use ScwMeilisearch\Meilisearch;
use ScwWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexSettingsPatch extends BaseRestController
{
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

    public function handler()
    {
        $validated = $this->validated();

        if (is_array($validated['settings']['synonyms'])) {
            $validated['settings']['synonyms'] = (object) [];
        }

        $mei = Meilisearch::getInstance();
        $response = $mei->patch('/indexes/' . $validated['index'] . '/settings', $validated['settings']);

        wp_send_json_success([
            'status'     => 'success',
            'message'    => $response
        ]);
    }
}
