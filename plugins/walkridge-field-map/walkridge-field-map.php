<?php

/**
 * Plugin Name:  Walkridge Field Map
 * Plugin URI:   https://github.com/matthummel-pa/wp-walkridge
 * Description:  A map of your tour stops for any location. Place pins in Tools → Field Map, show them with [wr_field_map], and let guests search, get directions and print their own list of stops. No API key needed.
 * Version:      2.0.0
 * Author:       Ridges & Valleys Studio
 * License:      GPLv2 or later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  wr-field-map
 * Requires PHP: 8.1
 * Requires at least: 6.4
 */
defined('ABSPATH') || exit;

define('WRFM_VERSION', '2.0.0');
define('WRFM_FILE', __FILE__);
define('WRFM_DIR', plugin_dir_path(__FILE__));
define('WRFM_URL', plugin_dir_url(__FILE__));

require_once WRFM_DIR.'includes/class-wrfm-store.php';
require_once WRFM_DIR.'includes/class-wrfm-plugin.php';
require_once WRFM_DIR.'includes/class-wrfm-rest.php';
require_once WRFM_DIR.'includes/class-wrfm-admin.php';

// New installs start with an empty map. Sites updating from 1.x keep the Gettysburg one.
register_activation_hook(__FILE__, [WRFM_Store::class, 'activate']);

WRFM_Plugin::instance();
