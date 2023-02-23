<?php

namespace ScwMeilisearch;

use Env\Env;
use GuzzleHttp\Client;
use ScwMeilisearch\PostResource;
use ScwMeilisearch\Traits\Singleton;

class ModelSync
{
    public static $indexAll;

    public static function init()
    {
        add_action('init', [__CLASS__, 'setupHooks']);
    }

    public static function setupHooks()
    {
        $indexable = get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'indexable_types');
        if (empty($indexable)) return;

        self::$indexAll = in_array('all', $indexable);
        add_action('save_post', [__CLASS__, 'save']);
        add_action('untrash_post', [__CLASS__, 'save']);
        add_action('publish_future_post', [__CLASS__, 'save']);
        add_action('added_term_relationships', [__CLASS__, 'changedCategory'], 10, 3);
        add_action('deleted_term_relationships', [__CLASS__, 'changedCategory'], 10, 3);
        add_action('before_delete_post', [__CLASS__, 'deleted']);
        add_action('wp_trash_post', [__CLASS__, 'deleted']);
    }

    public static function updateModel(int $postId)
    {
        $indexable = get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'indexable_types');

        $post = get_post($postId);
        $postType = $post->post_type;
        $status = $post->post_status;
        if ($status !== 'publish') return;
        if (in_array($postType, $indexable) === false) return;

        $indexes = [self::getIndex($postType)];
        if (self::$indexAll === true) $indexes[] = self::getIndex('all');

        $payload = [PostResource::single($post)];

        $mei = Meilisearch::getInstance();
        try {
            foreach ($indexes as $index) {
                $mei->post('indexes/' . $index . '/documents?primaryKey=id', $payload);
            }
        } catch (\Exception $e) {
            error_log(print_r($e->getMessage(), true));
        }
    }

    private static function getIndex($postType)
    {
        $prefix =  get_option(SCW_MEILISEARCH_OPTION_PREFIX . 'index_prefix');
        return $prefix . $postType;
    }

    public static function save($postId)
    {
        $parentId = wp_is_post_revision($postId);
        $postId = $parentId ? $parentId : $postId;
        self::updateModel($postId);
    }

    public static function changedCategory(int $postId, array $taxonomyIds, string $taxonomySlug)
    {
        if ($taxonomySlug !== 'category') return;

        self::updateModel($postId);
    }

    public static function deleted($postId)
    {
        $post = get_post($postId);
        $postType = $post->post_type;

        $indexes = [self::getIndex($postType)];
        if (self::$indexAll === true) $indexes[] = self::getIndex('all');

        $mei = Meilisearch::getInstance();
        try {
            foreach ($indexes as $index) {
                $mei->delete('indexes/' . $index . '/documents/' . $postId);
            }
        } catch (\Exception $e) {
            error_log(print_r($e->getMessage(), true));
        }
    }
}
