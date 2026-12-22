<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\IndexName;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class IndexesPut extends BaseRestController
{
    use SendsMeilisearchErrors;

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
        $types = (array) (get_option(WP_MEILISEARCH_OPTION_PREFIX . 'indexable_types') ?: []);
        $wanted = array_map([IndexName::class, 'fromType'], $types);

        $mei = Meilisearch::getInstance();
        $response = $this->orFail($mei->get('/indexes', ['limit' => 1000]));
        $existing = array_column($response->results, 'uid');

        $responses = [];
        $created = array_values(array_diff($wanted, $existing));
        foreach ($created as $index) {
            $responses[] = $this->orFail($mei->post('/indexes', [
                'uid' => $index,
                'primaryKey' => 'id'
            ]));
        }

        $deleted = $this->getUnselected($existing, $wanted);
        foreach ($deleted as $index) {
            $responses[] = $this->orFail($mei->delete('/indexes/' . $index));
        }

        wp_send_json_success([
            'status'     => 'success',
            'completed'  => $this->orFail($mei->waitForTasks($responses)),
            'created'    => $created,
            'deleted'    => $deleted
        ]);
    }

    /**
     * Find this site's indexes for post types that are no longer selected.
     * Without a prefix there's no way to know that an index belongs to this site, so none are returned.
     */
    private function getUnselected(array $existing, array $wanted): array
    {
        if (IndexName::prefix() === '') return [];

        return array_values(array_filter(
            array_diff($existing, $wanted),
            fn ($index) => IndexName::toType($index) !== null
        ));
    }
}
