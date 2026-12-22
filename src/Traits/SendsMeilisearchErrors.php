<?php

namespace EvoMark\WpMeilisearch\Traits;

use EvoMark\WpMeilisearch\IndexName;
use EvoMark\WpMeilisearch\MeilisearchError;

trait SendsMeilisearchErrors
{
    /**
     * End the request with an error response if the Meilisearch request failed, otherwise return its response
     */
    protected function orFail($response)
    {
        if ($response instanceof MeilisearchError) {
            wp_send_json_error($response->payload, $response->responseCode);
        }

        return $response;
    }

    /**
     * End the request with an error response if the index doesn't belong to this site, otherwise return its name
     */
    protected function allowedIndex($index): string
    {
        if (!is_string($index) || !IndexName::isAllowed($index)) {
            wp_send_json_error(['message' => "This index does not match your site's index prefix"], 403);
        }

        return $index;
    }
}
