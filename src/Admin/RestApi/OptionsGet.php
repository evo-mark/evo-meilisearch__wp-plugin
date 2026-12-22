<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class OptionsGet extends BaseRestController
{
    protected $path = 'options';
    protected $methods = 'GET';

    public function __construct()
    {
        $this->args = [
            'fields' => [
                'required' => true,
                'validate_callback' => function ($param) {
                    return is_array($param);
                }
            ]
        ];
    }

    public function authorise()
    {
        return current_user_can('manage_options');
    }

    public function handler(WP_REST_Request $request)
    {
        $fields =  $request->get_param('fields');
        $options = [];
        foreach ($fields as $field) {
            $options[$field] = get_option(WP_MEILISEARCH_OPTION_PREFIX . $field);
        }

        wp_send_json_success([
            'status'     => 'success',
            'options'     => $options
        ]);
    }
}
