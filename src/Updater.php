<?php

namespace EvoMark\WpMeilisearch;

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

/**
 * Checks for new versions of the plugin in its GitHub releases
 *
 * @see https://github.com/YahnisElsts/plugin-update-checker#github-integration
 */
class Updater
{
    private const REPOSITORY = 'https://github.com/evo-mark/evo-meilisearch__wp-plugin/';
    private const SLUG = 'evo-meilisearch';

    public static function run(): void
    {
        // Development and Composer installs should never replace themselves
        if (!WP_MEILISEARCH_IS_RELEASE) return;

        // Only use releases. The other options are GitHub's source archives, which don't include dependencies
        add_filter(
            'puc_vcs_update_detection_strategies-' . self::SLUG,
            fn ($strategies) => array_intersect_key($strategies, ['latest_release' => true])
        );

        $checker = PucFactory::buildUpdateChecker(
            self::REPOSITORY,
            WP_MEILISEARCH_ROOT_DIR . '/evo-meilisearch.php',
            self::SLUG
        );
        $checker->setBranch('main');

        // 2 = Vcs\Api::REQUIRE_RELEASE_ASSETS, which is in a namespace that changes with each minor version
        $checker->getVcsApi()->enableReleaseAssets('/^evo-meilisearch\.zip$/', 2);
    }
}
