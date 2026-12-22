<?php

use EvoMark\WpMeilisearch\Admin\MetaBox;
use EvoMark\WpMeilisearch\Admin\SettingsPage;
use EvoMark\WpMeilisearch\Cli;
use EvoMark\WpMeilisearch\Meilisearch;
use EvoMark\WpMeilisearch\ModelSync;
use EvoMark\WpMeilisearch\Updater;
use EvoWpRestRegistration\RestApi;

/**
 * Plugin Name:       WP Meilisearch
 * Plugin URI:        https://evomark.co.uk
 * Description:       Wordpress Meilisearch integration
 * Version:           1.0.0
 * Author:            evoMark
 * Author URI:        https://evomark.co.uk
 * License:           GPL v3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       evo-meilisearch
 * Requires at least: 6.0
 * Requires PHP:      8.2
 * Update URI:        https://github.com/evo-mark/evo-meilisearch__wp-plugin
 */

if (!defined('WPINC')) {
    die;
}

define('WP_MEILISEARCH_ROOT_DIR', __DIR__);
define('WP_MEILISEARCH_OPTION_PREFIX', 'scw_mei_');

// Changed to true by bin/build-package.sh
define('WP_MEILISEARCH_IS_RELEASE', false);

// Release builds include their dependencies, otherwise they're loaded by the site's own autoloader
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once __DIR__ . '/src/functions.php';

$connection = Meilisearch::getInstance();
SettingsPage::run();
$rest = new RestApi([
    'namespace' => 'EvoMark\\WpMeilisearch\\Admin\\RestApi\\',
    'version' => 1,
    'directory' => __DIR__ . '/src/Admin/RestApi',
    'base_url' => 'evo-meilisearch'
]);
ModelSync::init();
MetaBox::init();
Updater::run();

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('meilisearch', Cli::class);
}
