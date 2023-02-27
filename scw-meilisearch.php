<?php

use ScwMeilisearch\Admin\SettingsPage;
use ScwMeilisearch\Meilisearch;
use ScwMeilisearch\ModelSync;
use ScwWpRestRegistration\RestApi;

/**
 * Plugin Name:       SCW Meilisearch
 * Plugin URI:        https://southcoastweb.co.uk
 * Description:       Wordpress Meilisearch integration
 * Version:           1.0.0
 * Author:            southcoastweb
 * Author URI:        https://southcoastweb.co.uk
 * License:           None
 * Text Domain:       scw-meilisearch
 */

if (!defined('WPINC')) {
    die;
}

define('SCW_MEILISEARCH_ROOT_DIR', __DIR__);
define('SCW_MEILISEARCH_OPTION_PREFIX', 'scw_mei_');


$connection = Meilisearch::getInstance();
SettingsPage::run();
$rest = new RestApi([
    'namespace' => 'ScwMeilisearch\\Admin\\RestApi\\',
    'version' => 1,
    'directory' => __DIR__ . '/src/Admin/RestApi',
    'base_url' => 'scw-meilisearch'
]);
ModelSync::init();
