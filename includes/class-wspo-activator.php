<?php
/**
 * Activation logic.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Activator {

	const CRON_HOOK = 'wspo_scheduled_database_cleanup';

	/**
	 * Run activation tasks.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}

		if ( false === get_option( 'wspo_settings', false ) ) {
			add_option(
				'wspo_settings',
				array(
					'database_optimizer_enabled' => 1,
					'image_optimizer_enabled'    => 1,
					'core_web_vitals_enabled'    => 1,
					'script_manager_enabled'     => 1,
					'enable_webp'                => 1,
				)
			);
		}
	}
}
