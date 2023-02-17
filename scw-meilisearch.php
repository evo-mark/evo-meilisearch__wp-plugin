<?php

use ScwMeilisearch\Meilisearch;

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


$connection = Meilisearch::getInstance();
