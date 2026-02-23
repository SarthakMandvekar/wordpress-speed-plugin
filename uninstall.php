<?php
/**
 * Uninstall cleanup.
 *
 * @package WSPO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wspo_settings' );
delete_option( 'wspo_last_db_cleanup' );
delete_option( 'wspo_optimized_images_count' );
