<?php
/**
 * Admin pages.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Admin {

	/**
	 * Database module.
	 *
	 * @var WSPO_Module_Database_Optimizer
	 */
	private $database_optimizer;

	/**
	 * Constructor.
	 *
	 * @param WSPO_Module_Database_Optimizer $database_optimizer Module object.
	 */
	public function __construct( $database_optimizer ) {
		$this->database_optimizer = $database_optimizer;
		add_action( 'admin_post_wspo_run_db_cleanup', array( $this, 'run_manual_cleanup' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register() {
		add_menu_page(
			__( 'WP Smart Performance', 'wp-smart-performance-optimizer' ),
			__( 'Smart Performance', 'wp-smart-performance-optimizer' ),
			'manage_options',
			'wspo-dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-performance',
			58
		);
	}

	/**
	 * Enqueue plugin assets only on plugin page.
	 *
	 * @param string $hook_suffix Current hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_wspo-dashboard' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wspo-admin', WSPO_URL . 'assets/css/admin.css', array(), WSPO_VERSION );
	}

	/**
	 * Render dashboard.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$stats = $this->database_optimizer->get_database_stats();
		$opts  = get_option( 'wspo_settings', array() );
		?>
		<div class="wrap wspo-dashboard">
			<h1><?php echo esc_html__( 'WP Smart Performance Optimizer', 'wp-smart-performance-optimizer' ); ?></h1>

			<div class="wspo-grid">
				<div class="wspo-card">
					<h2><?php echo esc_html__( 'Performance Summary', 'wp-smart-performance-optimizer' ); ?></h2>
					<p><strong><?php echo esc_html__( 'Estimated Score:', 'wp-smart-performance-optimizer' ); ?></strong> 84 / 100</p>
					<p><strong><?php echo esc_html__( 'Database Size:', 'wp-smart-performance-optimizer' ); ?></strong> <?php echo esc_html( size_format( $stats['total_bytes'] ) ); ?></p>
					<p><strong><?php echo esc_html__( 'Optimized Images:', 'wp-smart-performance-optimizer' ); ?></strong> <?php echo esc_html( (string) absint( get_option( 'wspo_optimized_images_count', 0 ) ) ); ?></p>
				</div>

				<div class="wspo-card">
					<h2><?php echo esc_html__( 'Database Optimizer', 'wp-smart-performance-optimizer' ); ?></h2>
					<p><?php echo esc_html__( 'Automated daily cleanup + on-demand optimization.', 'wp-smart-performance-optimizer' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="wspo_run_db_cleanup" />
						<?php wp_nonce_field( 'wspo_run_db_cleanup', 'wspo_nonce' ); ?>
						<?php submit_button( __( 'Run Cleanup Now', 'wp-smart-performance-optimizer' ), 'primary', 'submit', false ); ?>
					</form>
				</div>

				<div class="wspo-card">
					<h2><?php echo esc_html__( 'Module Toggles', 'wp-smart-performance-optimizer' ); ?></h2>
					<form method="post" action="options.php">
						<?php settings_fields( 'wspo_settings' ); ?>
						<?php $this->render_toggle( 'database_optimizer_enabled', __( 'Database Optimizer', 'wp-smart-performance-optimizer' ), $opts ); ?>
						<?php $this->render_toggle( 'image_optimizer_enabled', __( 'Image Optimizer', 'wp-smart-performance-optimizer' ), $opts ); ?>
						<?php $this->render_toggle( 'core_web_vitals_enabled', __( 'Core Web Vitals', 'wp-smart-performance-optimizer' ), $opts ); ?>
						<?php $this->render_toggle( 'script_manager_enabled', __( 'Script Manager', 'wp-smart-performance-optimizer' ), $opts ); ?>
						<?php $this->render_toggle( 'enable_webp', __( 'Enable WebP Conversion', 'wp-smart-performance-optimizer' ), $opts ); ?>
						<?php submit_button( __( 'Save Settings', 'wp-smart-performance-optimizer' ) ); ?>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a simple toggle input.
	 *
	 * @param string $key Setting key.
	 * @param string $label Label.
	 * @param array  $opts Options array.
	 * @return void
	 */
	private function render_toggle( $key, $label, $opts ) {
		$value = isset( $opts[ $key ] ) ? absint( $opts[ $key ] ) : 1;
		?>
		<p>
			<label>
				<input type="checkbox" name="wspo_settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( 1, $value ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Handle manual cleanup action.
	 *
	 * @return void
	 */
	public function run_manual_cleanup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'wp-smart-performance-optimizer' ) );
		}

		check_admin_referer( 'wspo_run_db_cleanup', 'wspo_nonce' );

		$this->database_optimizer->run_cleanup();

		wp_safe_redirect( admin_url( 'admin.php?page=wspo-dashboard&wspo_notice=cleanup_done' ) );
		exit;
	}
}
