<?php

namespace EvoMark\WpMeilisearch\Admin\RestApi;

use WP_REST_Request;
use EvoMark\WpMeilisearch\IndexName;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\MeilisearchError;
use EvoMark\WpMeilisearch\ModelSync;
use EvoMark\WpMeilisearch\PostResource;
use EvoMark\WpMeilisearch\Traits\SendsMeilisearchErrors;
use EvoWpRestRegistration\BaseRestController;

defined('ABSPATH') or exit;

class DocumentsPost extends BaseRestController
{
    use SendsMeilisearchErrors;

    private const BATCH_SIZE = 100;
    private const UPLOAD_TIMEOUT = 30.0;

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

        $postTypes = $type === 'all' ? $this->getSelectedTypes() : [$type];
        $postIds = empty($postTypes) ? [] : get_posts([
            'post_type' => $postTypes,
            'post_status' => ['publish', 'inherit'],
            'has_password' => false,
            'numberposts' => -1,
            'fields' => 'ids',
        ]);

        $mei = Meilisearch::getInstance();
        $existingIds = $this->getExistingIds($index);
        $indexedIds = [];
        $responses = [];

        // Upload before removing anything, so that a failure doesn't leave the index empty
        foreach (array_chunk($postIds, self::BATCH_SIZE) as $batch) {
            $posts = get_posts([
                'post_type' => $postTypes,
                'post_status' => ['publish', 'inherit'],
                'post__in' => $batch,
                'numberposts' => count($batch),
            ]);
            $posts = array_values(array_filter($posts, [ModelSync::class, 'isPublic']));
            if (empty($posts)) continue;

            $responses[] = $this->orFail($mei->post(
                'indexes/' . $index . '/documents?primaryKey=id',
                PostResource::collection($posts),
                self::UPLOAD_TIMEOUT
            ));
            array_push($indexedIds, ...array_column($posts, 'ID'));
        }

        $staleIds = array_values(array_diff($existingIds, $indexedIds));
        if (!empty($staleIds)) {
            $responses[] = $this->orFail($mei->post('indexes/' . $index . '/documents/delete-batch', $staleIds, self::UPLOAD_TIMEOUT));
        }

        wp_send_json_success([
            'status'     => 'success',
            'completed'  => $this->orFail($mei->waitForTasks($responses)),
            'indexed'    => count($indexedIds),
            'removed'    => count($staleIds)
        ]);
    }

    private function getSelectedTypes(): array
    {
        $types = (array) (get_option(WP_MEILISEARCH_OPTION_PREFIX . 'indexable_types') ?: []);

        return array_values(array_diff($types, ['all']));
    }

    /**
     * Get the IDs of every document currently in the index
     */
    private function getExistingIds(string $index): array
    {
        $mei = Meilisearch::getInstance();
        $limit = 1000;
        $ids = [];

        do {
            $response = $mei->get('indexes/' . $index . '/documents', [
                'fields' => 'id',
                'limit' => $limit,
                'offset' => count($ids),
            ]);

            // The index will be created by the first upload
            if ($response instanceof MeilisearchError && $response->responseCode === 404) return [];

            $this->orFail($response);
            $page = array_column($response->results, 'id');
            $ids = array_merge($ids, $page);
        } while (count($page) === $limit);

        return $ids;
    }
}
