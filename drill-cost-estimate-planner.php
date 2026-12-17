<?php
/**
 * Plugin Name: Drill Cost Estimate Planner
 * Plugin URI: https://example.com/drill-cost-estimate-planner
 * Description: Dynamic construction quote planner with editable services, materials, locations, size presets, timelines, and lead capture.
 * Version: 1.0.0
 * Author: Codex
 * License: GPL-2.0-or-later
 * Text Domain: drill-cost-estimate-planner
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DCEP_VERSION', '1.0.0' );
define( 'DCEP_PLUGIN_FILE', __FILE__ );
define( 'DCEP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCEP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once DCEP_PLUGIN_DIR . 'includes/class-dcep-plugin.php';

DCEP_Plugin::instance();

register_activation_hook( __FILE__, array( 'DCEP_Plugin', 'activate' ) );
