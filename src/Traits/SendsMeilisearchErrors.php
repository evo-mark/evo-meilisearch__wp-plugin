<?php

namespace EvoMark\WpMeilisearch\Traits;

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
}
