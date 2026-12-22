<?php

namespace EvoMark\WpMeilisearch;

use EvoMark\WpMeilisearch\PostResource;

class ModelSync
{
    private const BATCH_SIZE = 100;

    public static $indexAll;

    /** Post IDs to index, as [id => true] */
    private static array $updates = [];

    /** Posts to remove from their indexes, as [id => post type] */
    private static array $removals = [];

    public static function init()
    {
        add_action('init', [__CLASS__, 'setupHooks']);
    }

    public static function setupHooks()
    {
        $indexable = self::getIndexableTypes();
        if (empty($indexable) || !Meilisearch::getInstance()->isConfigured()) return;

        self::$indexAll = in_array('all', $indexable, true);
        add_action('save_post', [__CLASS__, 'save']);
        add_action('untrash_post', [__CLASS__, 'save']);
        add_action('publish_future_post', [__CLASS__, 'save']);
        add_action('added_term_relationship', [__CLASS__, 'changedTerms'], 10, 3);
        add_action('deleted_term_relationships', [__CLASS__, 'changedTerms'], 10, 3);
        add_action('transition_post_status', [__CLASS__, 'changedStatus'], 10, 3);
        add_action('before_delete_post', [__CLASS__, 'deleted']);

        // Terms are often saved after the post, so wait until everything has been written before indexing
        add_action('shutdown', [__CLASS__, 'flush']);
    }

    public static function save($postId)
    {
        $parentId = wp_is_post_revision($postId);
        self::$updates[$parentId ? $parentId : $postId] = true;
    }

    /**
     * @param int|array $termTaxonomyIds A single ID when added, an array of IDs when deleted
     */
    public static function changedTerms($postId, $termTaxonomyIds, $taxonomy)
    {
        if (!in_array($taxonomy, ['category', 'post_tag'], true)) return;

        self::$updates[$postId] = true;
    }

    /**
     * Remove posts that are no longer public, e.g. now draft, private or trashed
     */
    public static function changedStatus($newStatus, $oldStatus, $post)
    {
        if ($oldStatus === 'publish' && $newStatus !== 'publish') {
            self::$removals[$post->ID] = $post->post_type;
        }
    }

    public static function deleted($postId)
    {
        $post = get_post($postId);
        if ($post) self::$removals[$post->ID] = $post->post_type;
    }

    /**
     * Send all of the changes made during this request to Meilisearch
     */
    public static function flush()
    {
        $updates = array_keys(self::$updates);
        $removals = self::$removals;
        self::$updates = self::$removals = [];

        $indexable = self::getIndexableTypes();
        $mei = Meilisearch::getInstance();

        try {
            $postsByIndex = [];
            foreach ($updates as $postId) {
                $post = get_post($postId);
                if (!$post || $post->post_status !== 'publish') continue;

                // Published again since it was queued for removal
                unset($removals[$postId]);

                if (!in_array($post->post_type, $indexable, true)) continue;
                foreach (self::getIndexes($post->post_type) as $index) {
                    $postsByIndex[$index][] = $post;
                }
            }

            foreach ($postsByIndex as $index => $posts) {
                foreach (array_chunk($posts, self::BATCH_SIZE) as $batch) {
                    self::logFailure($mei->post('indexes/' . $index . '/documents?primaryKey=id', PostResource::collection($batch)));
                }
            }

            foreach ($removals as $postId => $postType) {
                if (!in_array($postType, $indexable, true)) continue;
                foreach (self::getIndexes($postType) as $index) {
                    self::logFailure($mei->delete('indexes/' . $index . '/documents/' . $postId));
                }
            }
        } catch (\Throwable $e) {
            error_log('WP Meilisearch: ' . $e->getMessage());
        }
    }

    private static function getIndexableTypes(): array
    {
        return (array) (get_option(WP_MEILISEARCH_OPTION_PREFIX . 'indexable_types') ?: []);
    }

    private static function getIndexes(string $postType): array
    {
        $indexes = [IndexName::fromType($postType)];
        if (self::$indexAll === true) $indexes[] = IndexName::fromType('all');

        return $indexes;
    }

    private static function logFailure($response): void
    {
        if ($response instanceof MeilisearchError) {
            error_log('WP Meilisearch: ' . $response->getMessage());
        }
    }
}
