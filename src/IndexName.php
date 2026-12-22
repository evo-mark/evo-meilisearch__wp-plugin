<?php

namespace EvoMark\WpMeilisearch;

/**
 * Converts between post types and the prefixed index names used on the Meilisearch server
 */
class IndexName
{
    public static function prefix(): string
    {
        return (string) get_option(WP_MEILISEARCH_OPTION_PREFIX . 'index_prefix');
    }

    public static function fromType(string $type): string
    {
        return self::prefix() . $type;
    }

    public static function hasPrefix(string $index): bool
    {
        return str_starts_with($index, self::prefix());
    }

    /**
     * Get the post type (or "all") that an index is for, or null if it isn't one of ours
     */
    public static function toType(string $index): ?string
    {
        if (!self::hasPrefix($index)) return null;

        $type = substr($index, strlen(self::prefix()));

        return $type === 'all' || post_type_exists($type) ? $type : null;
    }
}
