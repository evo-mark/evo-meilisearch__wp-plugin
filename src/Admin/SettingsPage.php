<?php

namespace ScwMeilisearch\Admin;

use Southcoastweb\Vite;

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
            if ($screen->base !== "settings_page_scw-meilisearch") return $arr;
            else return array_filter($arr, fn ($style) => in_array($style, ['forms']) === false);
        });
        self::resources();
    }

    public static function register()
    {
        add_options_page(
            'SCW Meilisearch',
            'Searching',
            'manage_options',
            'scw-meilisearch',
            [__CLASS__, 'render']
        );
    }

    public static function render()
    {
?>
        <div id="scw-meilisearch-settings-page"></div>
<?php
    }

    public static function resources()
    {
        add_action('admin_enqueue_scripts', function (): void {
            $screen = get_current_screen();

            if ($screen->base !== "settings_page_scw-meilisearch") return;

            add_action('admin_head', function () {
                echo "<style>html,body {background:#0f172a}.notice-error.is-dismissible {display: none;}</style>";
            });

            add_filter('admin_footer_text', '__return_empty_string', 11);
            add_filter('update_footer', '__return_empty_string', 11);
            add_filter('vite_for_wp__asset_url', function ($url) {
                $url = str_replace(SCW_MEILISEARCH_ROOT_DIR, '/plugins/scw-meilisearch', $url);
                return $url;
            });

            Vite\enqueue_asset(
                SCW_MEILISEARCH_ROOT_DIR . '/dist',
                'resources/js/main.js',
                [
                    'handle' => 'scw-meilisearch-settings',
                    'dependencies' => [], // Optional script dependencies. Defaults to empty array.
                    'css-dependencies' => [], // Optional style dependencies. Defaults to empty array.
                    'css-media' => 'all', // Optional.
                    'css-only' => false, // Optional. Set to true to only load style assets in production mode.
                    'in-footer' => true, // Optional. Defaults to false.
                ]
            );

            $categories = get_terms([
                'taxonomy' => 'category'
            ]);

            $categories = array_map(fn ($cat) => $cat->name, $categories);

            wp_localize_script('scw-meilisearch-settings', '$meilisearch', [
                'restUrl' => rest_url('scw-meilisearch/v1'),
                'restNonce'  => wp_create_nonce('wp_rest'),
                'categories' => array_values($categories)
            ]);
        });
    }

    public static function registerSettings()
    {
        register_setting('scw-meilisearch', SCW_MEILISEARCH_OPTION_PREFIX . 'host', [
            'type' => 'string',
            'description' => 'The URL of your Meilisearch server',
            'default' => '',
            'sanitize_callback' => fn ($param) => preg_replace("#^http(s)?://#i", "", $param)
        ]);

        register_setting('scw-meilisearch', SCW_MEILISEARCH_OPTION_PREFIX . 'admin_key', [
            'type' => 'string',
            'description' => 'The Admin API key, used for updating/deleting indexes and documents on your Meilisearch server',
            'default' => '',
            'sanitize_callback' => fn ($param) => trim($param)
        ]);

        register_setting('scw-meilisearch', SCW_MEILISEARCH_OPTION_PREFIX . 'site_key', [
            'type' => 'string',
            'description' => 'The Site API Key, used for searching your indexes from the frontend',
            'default' => '',
            'sanitize_callback' => fn ($param) => trim($param)
        ]);

        register_setting('scw-meilisearch', SCW_MEILISEARCH_OPTION_PREFIX . 'indexable_types', [
            'type' => 'array',
            'description' => 'The post types that will be indexed on your Meilisearch server',
            'default' => [],
        ]);

        register_setting('scw-meilisearch', SCW_MEILISEARCH_OPTION_PREFIX . 'index_prefix', [
            'type' => 'string',
            'description' => 'All indexes will be prefixed with this string and only indexes with this prefix will be available via Wordpress',
            'default' => '',
        ]);
    }
}
