<?php

namespace EvoMark\WpMeilisearch;

use WP_Error;

/**
 * Searches this site's indexes with the Site API Key, for use by themes and other plugins
 */
class Search
{
    /**
     * @param array $args "type", "page" and "limit", plus any of Meilisearch's own search parameters
     * @return object|WP_Error Meilisearch's response
     */
    public static function query(string $term, array $args = []): object
    {
        if (self::siteKey() === null) {
            return new WP_Error('meilisearch_not_configured', 'Please set your Meilisearch URL and a search-only Site API Key');
        }

        $type = $args['type'] ?? self::defaultType();
        if ($type === null) {
            return new WP_Error('meilisearch_no_type', 'Choose a post type to search, or select "All" in the settings to search them together');
        }
        if (!in_array($type, Options::indexableTypes(), true)) {
            return new WP_Error('meilisearch_not_indexed', 'Not selected for indexing in the settings: ' . $type);
        }

        $body = array_filter($args, fn ($value) => $value !== null);
        unset($body['type'], $body['page'], $body['limit']);

        $body['q'] = $term;
        $body['page'] = max(1, (int) ($args['page'] ?? 1));
        $body['hitsPerPage'] = max(1, (int) ($args['limit'] ?? 10));

        $response = Meilisearch::forSearch()->post('indexes/' . IndexName::fromType($type) . '/search', $body);

        if ($response instanceof MeilisearchError) {
            return new WP_Error('meilisearch_failed', $response->getMessage(), ['status' => $response->responseCode]);
        }
        if (!is_object($response)) return new WP_Error('meilisearch_failed', 'Unexpected response from your Meilisearch server');

        return $response;
    }

    /**
     * What a browser needs to search directly. Everything in here is public
     */
    public static function config(): ?array
    {
        $key = self::siteKey();
        if ($key === null) return null;

        $types = Options::indexableTypes();

        return [
            'url' => Meilisearch::getClientUrl(),
            'key' => $key,
            'indexes' => array_combine($types, array_map([IndexName::class, 'fromType'], $types)),
        ];
    }

    /**
     * The combined index, or the only one there is
     */
    private static function defaultType(): ?string
    {
        $types = Options::indexableTypes();
        if (in_array('all', $types, true)) return 'all';

        return count($types) === 1 ? reset($types) : null;
    }

    /**
     * Null if searching isn't set up, or if the admin key was entered by mistake, as this key is made public
     */
    private static function siteKey(): ?string
    {
        $key = (string) get_option(WP_MEILISEARCH_OPTION_PREFIX . 'site_key');
        if ($key === '' || !Meilisearch::getInstance()->isConfigured()) return null;

        return $key === get_option(WP_MEILISEARCH_OPTION_PREFIX . 'admin_key') ? null : $key;
    }
}
