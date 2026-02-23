<?php
/**
 * Main plugin class.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var WSPO_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Admin instance.
	 *
	 * @var WSPO_Admin
	 */
	private $admin;

	/**
	 * Database optimizer module.
	 *
	 * @var WSPO_Module_Database_Optimizer
	 */
	private $database_optimizer;

	/**
	 * Script manager module.
	 *
	 * @var WSPO_Module_Script_Manager
	 */
	private $script_manager;

	/**
	 * Get singleton instance.
	 *
	 * @return WSPO_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'init_modules' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_admin' ) );
	}

	/**
	 * Activation hook callback.
	 *
	 * @return void
	 */
	public static function activate() {
		WSPO_Activator::activate();
	}

	/**
	 * Deactivation hook callback.
	 *
	 * @return void
	 */
	public static function deactivate() {
		WSPO_Deactivator::deactivate();
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init_modules() {
		$this->database_optimizer = new WSPO_Module_Database_Optimizer();
		$this->database_optimizer->init();

		$this->script_manager = new WSPO_Module_Script_Manager();
		$this->script_manager->init();
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wspo_settings',
			'wspo_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	public function sanitize_settings( $settings ) {
		$defaults = array(
			'database_optimizer_enabled' => 1,
			'image_optimizer_enabled'    => 1,
			'core_web_vitals_enabled'    => 1,
			'script_manager_enabled'     => 1,
			'enable_webp'                => 1,
		);

		$settings = is_array( $settings ) ? $settings : array();
		$clean    = array();

		foreach ( $defaults as $key => $default ) {
			$clean[ $key ] = isset( $settings[ $key ] ) ? absint( $settings[ $key ] ) : $default;
		}

		return $clean;
	}

	/**
	 * Register admin pages.
	 *
	 * @return void
	 */
	public function register_admin() {
		$this->admin = new WSPO_Admin( $this->database_optimizer );
		$this->admin->register();
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wp-smart-performance-optimizer', false, dirname( plugin_basename( WSPO_FILE ) ) . '/languages' );
	}
}
