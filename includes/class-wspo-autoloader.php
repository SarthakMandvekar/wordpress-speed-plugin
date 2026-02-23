<?php
/**
 * Autoloader.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Autoloader {

	/**
	 * Register autoload callback.
	 *
	 * @return void
	 */
	public static function init() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Auto-load plugin classes.
	 *
	 * @param string $class Class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		if ( 0 !== strpos( $class, 'WSPO_' ) ) {
			return;
		}

		$file = strtolower( str_replace( '_', '-', $class ) );

		$map = array(
			'wspo-plugin'                      => WSPO_PATH . 'includes/class-wspo-plugin.php',
			'wspo-activator'                   => WSPO_PATH . 'includes/class-wspo-activator.php',
			'wspo-deactivator'                 => WSPO_PATH . 'includes/class-wspo-deactivator.php',
			'wspo-admin'                       => WSPO_PATH . 'admin/class-wspo-admin.php',
			'wspo-module-database-optimizer'   => WSPO_PATH . 'modules/database/class-wspo-module-database-optimizer.php',
			'wspo-module-script-manager'       => WSPO_PATH . 'modules/script-manager/class-wspo-module-script-manager.php',
		);

		if ( isset( $map[ $file ] ) && file_exists( $map[ $file ] ) ) {
			require_once $map[ $file ];
		}
	}
}
