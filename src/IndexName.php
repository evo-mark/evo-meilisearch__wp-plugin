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
     * Whether this site may view or change an index. Without a prefix, that's every index on the server
     *
     * Names are used in request paths, so anything Meilisearch wouldn't accept as a name (e.g. "../") is refused.
     */
    public static function isAllowed(string $index): bool
    {
        return preg_match('/^[a-zA-Z0-9_-]+$/D', $index) === 1 && self::hasPrefix($index);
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
