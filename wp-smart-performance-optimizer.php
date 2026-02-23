<?php
/**
 * Plugin Name: WP Smart Performance Optimizer
 * Description: Production-ready performance optimization suite with modular architecture.
 * Version: 1.0.0
 * Author: WP Smart Team
 * Text Domain: wp-smart-performance-optimizer
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WSPO_VERSION', '1.0.0' );
define( 'WSPO_FILE', __FILE__ );
define( 'WSPO_PATH', plugin_dir_path( __FILE__ ) );
define( 'WSPO_URL', plugin_dir_url( __FILE__ ) );

require_once WSPO_PATH . 'includes/class-wspo-autoloader.php';

WSPO_Autoloader::init();

register_activation_hook( WSPO_FILE, array( 'WSPO_Plugin', 'activate' ) );
register_deactivation_hook( WSPO_FILE, array( 'WSPO_Plugin', 'deactivate' ) );

WSPO_Plugin::instance();
