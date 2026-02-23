<?php
/**
 * Deactivation logic.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( WSPO_Activator::CRON_HOOK );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, WSPO_Activator::CRON_HOOK );
		}
	}
}
