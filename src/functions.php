<?php

/**
 * Global functions for themes and other plugins
 */

use EvoMark\WpMeilisearch\Search;

if (!function_exists('meilisearch')) {
    /**
     * Search your indexed posts
     *
     * @param string $term What to search for
     * @param array $args {
     *     Any of Meilisearch's search parameters (e.g. "filter", "sort" or "facets"), as well as:
     *
     *     @type string $type  Post type to search, or "all" for the combined index, which is the default if it's selected
     *     @type int    $page  Page of results to get. Default 1
     *     @type int    $limit Results per page. Default 10
     * }
     * @return object|WP_Error Meilisearch's response, with "hits", "totalHits" and "totalPages"
     */
    function meilisearch(string $term, array $args = []): object
    {
        return Search::query($term, $args);
    }
}

if (!function_exists('meilisearch_config')) {
    /**
     * Get the "url", "key" and "indexes" (by post type) that JavaScript needs to search from the browser
     *
     * @return array|null Null if the URL or a search-only Site API Key hasn't been set
     */
    function meilisearch_config(): ?array
    {
        return Search::config();
    }
}
