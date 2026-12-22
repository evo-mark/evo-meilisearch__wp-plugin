<?php

namespace EvoMark\WpMeilisearch;

/**
 * Decides which posts may be found by searching
 */
class Visibility
{
    public const EXCLUDE_META = '_evo_meilisearch_exclude';
    public const FILTER = 'evo-meilisearch_should-index';

    /**
     * Whether a post can be viewed by anybody, so is safe to be searchable
     */
    public static function isPublic(\WP_Post $post): bool
    {
        if ($post->post_password !== '') return false;
        if ($post->post_type !== 'attachment') return $post->post_status === 'publish';
        if ($post->post_status !== 'inherit') return false;

        // Attachments are only as visible as the post they were uploaded to
        $parent = $post->post_parent ? get_post($post->post_parent) : null;

        return !$parent || self::isPublic($parent);
    }

    /**
     * Whether a post is public and hasn't been excluded from search
     */
    public static function isSearchable(\WP_Post $post): bool
    {
        if (!self::isPublic($post)) return false;

        $isSearchable = true;
        foreach (self::hiddenBy() as $key => $hiddenValue) {
            $value = get_post_meta($post->ID, $key, true);
            if (is_array($value) ? in_array($hiddenValue, $value, true) : (string) $value === $hiddenValue) {
                $isSearchable = false;
                break;
            }
        }

        return (bool) apply_filters(self::FILTER, $isSearchable, $post);
    }

    /**
     * Meta values that hide a post from search, keyed by meta key
     */
    public static function hiddenBy(): array
    {
        $hiddenBy = [self::EXCLUDE_META => '1'];
        if (!Options::respectsNoindex()) return $hiddenBy;

        // Settings left behind by a plugin that's no longer active are ignored
        if (defined('WPSEO_VERSION')) $hiddenBy['_yoast_wpseo_meta-robots-noindex'] = '1';
        if (defined('RANK_MATH_VERSION')) $hiddenBy['rank_math_robots'] = 'noindex';
        if (defined('SEOPRESS_VERSION')) $hiddenBy['_seopress_robots_index'] = 'yes';
        if (defined('THE_SEO_FRAMEWORK_VERSION')) $hiddenBy['_genesis_noindex'] = '1';

        return $hiddenBy;
    }

    /**
     * Count the searchable posts without loading them. Posts hidden by the filter can't be taken into account
     */
    public static function count(array $postTypes): int
    {
        global $wpdb;
        if (empty($postTypes)) return 0;

        $types = implode(', ', array_fill(0, count($postTypes), '%s'));
        $values = $postTypes;
        $hidden = [];
        foreach (self::hiddenBy() as $key => $hiddenValue) {
            $hidden[] = '(m.meta_key = %s AND (m.meta_value = %s OR m.meta_value LIKE %s))';
            // Arrays are stored serialized
            array_push($values, $key, $hiddenValue, 'a:%' . $wpdb->esc_like('"' . $hiddenValue . '"') . '%');
        }

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->posts} parent ON parent.ID = p.post_parent AND p.post_type = 'attachment'
            WHERE p.post_type IN ($types)
            AND p.post_password = ''
            AND (
                (p.post_type <> 'attachment' AND p.post_status = 'publish')
                OR (p.post_type = 'attachment' AND p.post_status = 'inherit' AND (
                    parent.ID IS NULL
                    OR (parent.post_password = '' AND parent.post_status IN ('publish', 'inherit'))
                ))
            )
            AND NOT EXISTS (
                SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND (" . implode(' OR ', $hidden) . ")
            )",
            $values
        ));
    }
}
