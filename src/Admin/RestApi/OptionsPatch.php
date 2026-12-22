<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class OptionsPatch extends BaseRestController
{
    protected $path = 'options';
    protected $methods = 'PATCH';
    protected $rules = [
        'host'     => ['string'],
        'admin_key' => ['string'],
        'site_key' => ['string'],
        'indexable_types' => ['array'],
        'index_prefix' => ['string'],
        'custom_fields' => ['array'],
        'taxonomies' => ['array'],
        'respect_noindex' => ['boolean']
    ];

    public function __construct()
    {
    }

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        foreach ($this->validator->validated as $key => $value) {
            update_option(WP_MEILISEARCH_OPTION_PREFIX . $key, $value);
        }

        wp_send_json_success([
            'status'     => 'success',
        ]);
    }
}
