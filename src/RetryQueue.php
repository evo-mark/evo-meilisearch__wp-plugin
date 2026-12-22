<?php

namespace EvoMark\WpMeilisearch;

/**
 * Remembers posts whose changes couldn't be sent to Meilisearch, so they can be sent again later
 *
 * Each post has its own row in the options table, so that simultaneous requests can't overwrite each other's failures.
 */
class RetryQueue
{
    public const HOOK = 'evo_meilisearch_retry';

    private const DELAY = 5 * MINUTE_IN_SECONDS;
    private const ITEM_PREFIX = WP_MEILISEARCH_OPTION_PREFIX . 'retry_';
    private const ERROR_OPTION = WP_MEILISEARCH_OPTION_PREFIX . 'last_error';

    /**
     * @return array Post types, keyed by post ID
     */
    public static function all(): array
    {
        global $wpdb;

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like(self::ITEM_PREFIX) . '%'
        ));

        $items = [];
        foreach ($rows as $row) {
            $items[(int) substr($row->option_name, strlen(self::ITEM_PREFIX))] = $row->option_value;
        }

        return $items;
    }

    /**
     * @param array $items Post types, keyed by post ID
     */
    public static function add(array $items, string $error): void
    {
        foreach ($items as $postId => $postType) {
            update_option(self::ITEM_PREFIX . $postId, $postType, false);
        }

        update_option(self::ERROR_OPTION, $error, false);
        self::schedule();
    }

    public static function remove(array $postIds): void
    {
        foreach ($postIds as $postId) {
            delete_option(self::ITEM_PREFIX . $postId);
        }
    }

    public static function lastError(): string
    {
        return (string) get_option(self::ERROR_OPTION);
    }

    public static function schedule(): void
    {
        if (!wp_next_scheduled(self::HOOK)) {
            wp_schedule_single_event(time() + self::DELAY, self::HOOK);
        }
    }

    public static function notice(): void
    {
        if (!current_user_can('manage_options')) return;

        $count = count(self::all());
        if ($count === 0) return;

        // In case the event was lost, e.g. it ran while the plugin was deactivated
        self::schedule();

        printf(
            '<div class="notice notice-error"><p><strong>WP Meilisearch:</strong> %s</p><p>%s</p></div>',
            esc_html(sprintf(
                _n(
                    '%d post has changes that could not be sent to your search server. It will be tried again automatically.',
                    '%d posts have changes that could not be sent to your search server. They will be tried again automatically.',
                    $count,
                    'evo-meilisearch'
                ),
                $count
            )),
            esc_html(sprintf(__('Last error: %s', 'evo-meilisearch'), self::lastError()))
        );
    }
}
