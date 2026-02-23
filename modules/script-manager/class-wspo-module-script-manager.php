<?php
/**
 * Script manager module.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Module_Script_Manager {

	/**
	 * Init hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_post_rules' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'capture_and_apply_rules' ), 9999 );
	}

	/**
	 * Register settings metabox.
	 *
	 * @return void
	 */
	public function register_meta_box() {
		add_meta_box(
			'wspo-script-manager',
			__( 'WSPO Script Manager', 'wp-smart-performance-optimizer' ),
			array( $this, 'render_meta_box' ),
			null,
			'side'
		);
	}

	/**
	 * Render post-level script manager UI.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'wspo_script_manager_save', 'wspo_script_manager_nonce' );
		echo '<p>' . esc_html__( 'Select frontend handles to disable for this page.', 'wp-smart-performance-optimizer' ) . '</p>';
		echo '<p><em>' . esc_html__( 'Architecture note: dynamically populated via REST snapshot of handles.', 'wp-smart-performance-optimizer' ) . '</em></p>';
	}

	/**
	 * Save post rules.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function save_post_rules( $post_id ) {
		if ( ! isset( $_POST['wspo_script_manager_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wspo_script_manager_nonce'] ) ), 'wspo_script_manager_save' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$handles = array();
		if ( isset( $_POST['wspo_disabled_handles'] ) && is_array( $_POST['wspo_disabled_handles'] ) ) {
			$handles = array_map( 'sanitize_key', wp_unslash( $_POST['wspo_disabled_handles'] ) );
		}

		update_post_meta( $post_id, '_wspo_disabled_handles', $handles );
	}

	/**
	 * Apply page-level dequeue logic.
	 *
	 * @return void
	 */
	public function capture_and_apply_rules() {
		if ( is_admin() || ! is_singular() ) {
			return;
		}

		$post_id = get_queried_object_id();
		$handles = get_post_meta( $post_id, '_wspo_disabled_handles', true );

		if ( ! is_array( $handles ) ) {
			return;
		}

		foreach ( $handles as $handle ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
	}
}
