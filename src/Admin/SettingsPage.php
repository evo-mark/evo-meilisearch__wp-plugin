<?php

namespace EvoMark\WpMeilisearch\Admin;

use EvoMark\WpMeilisearch\Options;
use EvoMark\WpVite\WpVite;

class SettingsPage
{
    /** 
     * @hook init
     */
    public static function run()
    {
        add_action('rest_api_init', [__CLASS__, 'registerSettings']);
        add_action('admin_menu', [__CLASS__, 'register']);
        add_filter('print_styles_array', function ($arr) {
            if (!is_admin()) return $arr;
            $screen = get_current_screen();
            if ($screen->base !== "settings_page_evo-meilisearch") return $arr;
            else return array_filter($arr, fn ($style) => in_array($style, ['forms']) === false);
        });
        self::resources();
    }

    public static function register()
    {
        add_options_page(
            'WP Meilisearch',
            'Searching',
            'manage_options',
            'evo-meilisearch',
            [__CLASS__, 'render']
        );
    }

    public static function render()
    {
?>
        <div id="evo-meilisearch-settings-page"></div>
<?php
    }

    public static function resources()
    {
        add_action('admin_enqueue_scripts', function (): void {
            $screen = get_current_screen();

            if ($screen->base !== "settings_page_evo-meilisearch") return;

            add_action('admin_head', function () {
                echo "<style>html,body {background:#0f172a}.notice-error.is-dismissible {display: none;}</style>";
            });

            add_filter('admin_footer_text', '__return_empty_string', 11);
            add_filter('update_footer', '__return_empty_string', 11);

            $vite = new WpVite();
            $vite->enqueue([
                'namespace' => 'evo-meilisearch',
                'entryHandle' => 'evo-meilisearch-settings',
                'input' => 'resources/js/main.js',
                'admin' => true,
                'absolutePath' => WP_MEILISEARCH_ROOT_DIR,
                'absoluteUrl' => plugins_url('', WP_MEILISEARCH_ROOT_DIR . '/evo-meilisearch.php'),
                'buildDirectory' => 'dist',
            ]);

            $categories = get_terms([
                'taxonomy' => 'category'
            ]);

            $categories = array_map(fn ($cat) => $cat->name, $categories);

            // The dev server's scripts are not registered with WordPress, so attach the data to its own handle
            wp_register_script('evo-meilisearch-settings-data', false);
            wp_enqueue_script('evo-meilisearch-settings-data');
            wp_localize_script('evo-meilisearch-settings-data', '$meilisearch', [
                'restUrl' => rest_url('evo-meilisearch/v1'),
                'restNonce'  => wp_create_nonce('wp_rest'),
                'categories' => array_values($categories)
            ]);
        });
    }

    public static function registerSettings()
    {
        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'host', [
            'type' => 'string',
            'description' => 'The URL of your Meilisearch server',
            'default' => '',
            'sanitize_callback' => fn ($param) => preg_replace("#^http(s)?://#i", "", $param)
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'admin_key', [
            'type' => 'string',
            'description' => 'The Admin API key, used for updating/deleting indexes and documents on your Meilisearch server',
            'default' => '',
            'sanitize_callback' => fn ($param) => trim($param)
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'site_key', [
            'type' => 'string',
            'description' => 'The Site API Key, used for searching your indexes from the frontend',
            'default' => '',
            'sanitize_callback' => fn ($param) => trim($param)
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'indexable_types', [
            'type' => 'array',
            'description' => 'The post types that will be indexed on your Meilisearch server',
            'default' => [],
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'custom_fields', [
            'type' => 'array',
            'description' => 'Meta keys that will be included when posts are indexed',
            'default' => [],
            'sanitize_callback' => [Options::class, 'sanitizeList']
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'taxonomies', [
            'type' => 'array',
            'description' => 'Taxonomies that will be included when posts are indexed, besides categories and tags',
            'default' => [],
            'sanitize_callback' => [Options::class, 'sanitizeList']
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'respect_noindex', [
            'type' => 'boolean',
            'description' => 'Whether to leave out posts that an SEO plugin hides from search engines',
            'default' => false,
        ]);

        register_setting('evo-meilisearch', WP_MEILISEARCH_OPTION_PREFIX . 'index_prefix', [
            'type' => 'string',
            'description' => 'All indexes will be prefixed with this string and only indexes with this prefix will be available via Wordpress',
            'default' => '',
        ]);
    }
}
