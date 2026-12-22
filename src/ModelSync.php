<?php

namespace EvoMark\WpMeilisearch;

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
        $indexable = Options::indexableTypes();
        if (empty($indexable) || !Meilisearch::getInstance()->isConfigured()) return;

        self::$indexAll = in_array('all', $indexable, true);
        add_action('save_post', [__CLASS__, 'save']);
        add_action('add_attachment', [__CLASS__, 'save']);
        add_action('edit_attachment', [__CLASS__, 'save']);
        add_action('untrash_post', [__CLASS__, 'save']);
        add_action('publish_future_post', [__CLASS__, 'save']);
        add_action('added_term_relationship', [__CLASS__, 'changedTerms'], 10, 3);
        add_action('deleted_term_relationships', [__CLASS__, 'changedTerms'], 10, 3);
        add_action('added_post_meta', [__CLASS__, 'changedMeta'], 10, 3);
        add_action('updated_post_meta', [__CLASS__, 'changedMeta'], 10, 3);
        add_action('deleted_post_meta', [__CLASS__, 'changedMeta'], 10, 3);
        add_action('transition_post_status', [__CLASS__, 'changedStatus'], 10, 3);
        add_action('post_updated', [__CLASS__, 'changedPassword'], 10, 3);
        add_action('wp_media_attach_action', [__CLASS__, 'changedParent'], 10, 2);
        add_action('before_delete_post', [__CLASS__, 'deleted']);
        add_action('delete_attachment', [__CLASS__, 'deleted']);

        add_action(RetryQueue::HOOK, [__CLASS__, 'retry']);
        add_action(IndexSync::HOOK, [IndexSync::class, 'runFromCron']);
        add_action('admin_notices', [RetryQueue::class, 'notice']);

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
        if (!in_array($taxonomy, ['category', 'post_tag', ...Options::taxonomies()], true)) return;

        self::$updates[$postId] = true;
    }

    /**
     * Fields can be changed without saving the post, e.g. by other plugins
     */
    public static function changedMeta($metaIds, $postId, $key)
    {
        if (in_array($key, Options::customFields(), true) || isset(Visibility::hiddenBy()[$key])) {
            self::$updates[$postId] = true;
        }
    }

    /**
     * Remove posts that are no longer public, e.g. now draft, private or trashed
     */
    public static function changedStatus($newStatus, $oldStatus, $post)
    {
        if ($oldStatus === $newStatus) return;

        // Attachments have the "inherit" status instead of "publish"
        if (in_array($oldStatus, ['publish', 'inherit'], true)) {
            self::$removals[$post->ID] = $post->post_type;
        }

        if ($oldStatus === 'publish' || $newStatus === 'publish') self::queueAttachments($post->ID);
    }

    public static function changedPassword($postId, $after, $before)
    {
        if ($after->post_password !== $before->post_password) self::queueAttachments($postId);
    }

    /**
     * Runs when an attachment is attached to, or detached from, a post in the media library
     */
    public static function changedParent($action, $attachmentId)
    {
        self::$updates[$attachmentId] = true;
    }

    public static function deleted($postId)
    {
        $post = get_post($postId);
        if (!$post) return;

        self::$removals[$post->ID] = $post->post_type;
        self::queueAttachments($post->ID);
    }

    /**
     * Send the changes that failed earlier again
     */
    public static function retry()
    {
        foreach (RetryQueue::all() as $postId => $postType) {
            // The post may have changed since, so flush() will only remove it if it's no longer public
            self::$updates[$postId] = true;
            self::$removals[$postId] = $postType;
        }
    }

    /**
     * Send the changes that failed earlier again, without waiting for the end of the request
     *
     * @return int How many posts still couldn't be sent
     */
    public static function retryNow(): int
    {
        self::retry();
        self::flush();

        return count(RetryQueue::all());
    }

    /**
     * Send all of the changes made during this request to Meilisearch
     */
    public static function flush()
    {
        $updates = array_keys(self::$updates);
        $removals = self::$removals;
        self::$updates = self::$removals = [];
        if (empty($updates) && empty($removals)) return;

        $indexable = Options::indexableTypes();
        $mei = Meilisearch::getInstance();
        $handled = array_fill_keys($updates, true) + $removals;
        $failed = [];
        $error = '';
        $isOffline = false;

        // Returns whether the request worked. Once the server can't be reached, the rest fail without waiting for it
        $send = function (callable $request) use (&$error, &$isOffline): bool {
            if ($isOffline) return false;

            $response = $request();
            if (!$response instanceof MeilisearchError) return true;

            $error = $response->getMessage();
            $isOffline = $response->responseCode >= 500;
            error_log('WP Meilisearch: ' . $error);

            return false;
        };

        $idsByType = [];
        foreach ($updates as $postId) {
            $post = get_post($postId);
            if (!$post || !in_array($post->post_type, $indexable, true)) continue;

            if (Visibility::isSearchable($post)) {
                // Published again since it was queued for removal
                unset($removals[$postId]);
                $idsByType[$post->post_type][] = $postId;
            } elseif (in_array($post->post_status, ['publish', 'inherit'], true)) {
                // Now has a password, is excluded from search, or its parent is no longer public
                $removals[$postId] = $post->post_type;
            }
        }

        foreach ($idsByType as $postType => $postIds) {
            foreach (array_chunk($postIds, self::BATCH_SIZE) as $batch) {
                $documents = [];
                foreach ($batch as $postId) {
                    try {
                        $documents[$postId] = PostResource::single(get_post($postId));
                    } catch (\Throwable $e) {
                        $error = $e->getMessage();
                        $failed[$postId] = $postType;
                        error_log('WP Meilisearch: ' . $error);
                    }
                }
                if (empty($documents)) continue;

                foreach (self::getIndexes($postType) as $index) {
                    $sent = $send(fn () => $mei->post('indexes/' . $index . '/documents?primaryKey=id', array_values($documents)));
                    if (!$sent) $failed += array_fill_keys(array_keys($documents), $postType);
                }
            }
        }

        foreach ($removals as $postId => $postType) {
            if (!in_array($postType, $indexable, true)) continue;
            foreach (self::getIndexes($postType) as $index) {
                $sent = $send(fn () => $mei->delete('indexes/' . $index . '/documents/' . $postId));
                if (!$sent) $failed[$postId] = $postType;
            }
        }

        $recovered = array_diff_key(array_intersect_key(RetryQueue::all(), $handled), $failed);
        RetryQueue::remove(array_keys($recovered));
        if (!empty($failed)) RetryQueue::add($failed, $error);
    }

    /**
     * Attachments are only as visible as their parent, so need checking when it changes
     */
    private static function queueAttachments($parentId): void
    {
        if (!in_array('attachment', Options::indexableTypes(), true)) return;

        $attachmentIds = get_posts([
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_parent' => $parentId,
            'numberposts' => -1,
            'fields' => 'ids',
        ]);
        foreach ($attachmentIds as $id) self::$updates[$id] = true;
    }

    private static function getIndexes(string $postType): array
    {
        $indexes = [IndexName::fromType($postType)];
        if (self::$indexAll === true) $indexes[] = IndexName::fromType('all');

        return $indexes;
    }
}
