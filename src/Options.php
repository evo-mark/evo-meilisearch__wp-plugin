<?php

namespace EvoMark\WpMeilisearch;

/**
 * The plugin's settings, in the form that the rest of the plugin needs them
 */
class Options
{
    /**
     * Post types to index, which may include "all"
     */
    public static function indexableTypes(): array
    {
        return self::getArray('indexable_types');
    }

    /**
     * The post types whose posts belong in an index
     */
    public static function typesInIndex(string $type): array
    {
        return $type === 'all' ? array_values(array_diff(self::indexableTypes(), ['all'])) : [$type];
    }

    /**
     * Meta keys to include in documents
     */
    public static function customFields(): array
    {
        return self::getArray('custom_fields');
    }

    /**
     * Taxonomies to include in documents, besides categories and tags
     */
    public static function taxonomies(): array
    {
        return array_values(array_diff(self::getArray('taxonomies'), ['category', 'post_tag']));
    }

    public static function respectsNoindex(): bool
    {
        return (bool) get_option(WP_MEILISEARCH_OPTION_PREFIX . 'respect_noindex');
    }

    public static function sanitizeList($values): array
    {
        $values = array_map('trim', array_filter((array) $values, 'is_string'));

        return array_values(array_unique(array_filter($values, 'strlen')));
    }

    private static function getArray(string $name): array
    {
        return (array) (get_option(WP_MEILISEARCH_OPTION_PREFIX . $name) ?: []);
    }
}
