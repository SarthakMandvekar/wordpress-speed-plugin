<?php
/**
 * Database optimizer module.
 *
 * @package WSPO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WSPO_Module_Database_Optimizer {

	/**
	 * Initialize module hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( WSPO_Activator::CRON_HOOK, array( $this, 'run_cleanup' ) );
	}

	/**
	 * Execute all cleanup routines.
	 *
	 * @return array
	 */
	public function run_cleanup() {
		global $wpdb;

		$before = $this->get_database_stats();

		$this->clean_post_revisions();
		$this->delete_spam_and_trashed_comments();
		$this->remove_expired_transients();
		$this->remove_orphaned_metadata();
		$this->optimize_tables();

		$after = $this->get_database_stats();

		$report = array(
			'before_bytes' => $before['total_bytes'],
			'after_bytes'  => $after['total_bytes'],
			'saved_bytes'  => max( 0, $before['total_bytes'] - $after['total_bytes'] ),
			'ran_at'       => current_time( 'mysql' ),
		);

		update_option( 'wspo_last_db_cleanup', $report );

		return $report;
	}

	/**
	 * Keep latest three revisions per post.
	 *
	 * @return void
	 */
	private function clean_post_revisions() {
		global $wpdb;

		$sql = "
			DELETE r1 FROM {$wpdb->posts} r1
			INNER JOIN (
				SELECT p.ID
				FROM {$wpdb->posts} p
				INNER JOIN (
					SELECT post_parent, ID,
					ROW_NUMBER() OVER (PARTITION BY post_parent ORDER BY post_modified_gmt DESC, ID DESC) AS row_num
					FROM {$wpdb->posts}
					WHERE post_type = 'revision'
				) ranked ON ranked.ID = p.ID
				WHERE ranked.row_num > 3
			) old ON old.ID = r1.ID
		";

		$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	}

	/**
	 * Delete spam and trashed comments.
	 *
	 * @return void
	 */
	private function delete_spam_and_trashed_comments() {
		global $wpdb;

		$wpdb->query( "DELETE FROM {$wpdb->comments} WHERE comment_approved IN ('spam', 'trash')" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	}

	/**
	 * Delete expired transients.
	 *
	 * @return void
	 */
	private function remove_expired_transients() {
		global $wpdb;

		$now = time();

		$wpdb->query(
			$wpdb->prepare(
				"DELETE a, b FROM {$wpdb->options} a INNER JOIN {$wpdb->options} b ON b.option_name = REPLACE(a.option_name, '_transient_timeout_', '_transient_') WHERE a.option_name LIKE %s AND a.option_value < %d",
				'_transient_timeout_%',
				$now
			)
		); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	}

	/**
	 * Remove orphaned post/comment/user meta rows.
	 *
	 * @return void
	 */
	private function remove_orphaned_metadata() {
		global $wpdb;

		$wpdb->query( "DELETE pm FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query( "DELETE cm FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query( "DELETE um FROM {$wpdb->usermeta} um LEFT JOIN {$wpdb->users} u ON u.ID = um.user_id WHERE u.ID IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	}

	/**
	 * Optimize all tables in current database.
	 *
	 * @return void
	 */
	private function optimize_tables() {
		global $wpdb;

		$tables = $wpdb->get_col( 'SHOW TABLES' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

		if ( empty( $tables ) ) {
			return;
		}

		foreach ( $tables as $table ) {
			$wpdb->query( "OPTIMIZE TABLE `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		}
	}

	/**
	 * Get aggregated DB size stats.
	 *
	 * @return array
	 */
	public function get_database_stats() {
		global $wpdb;

		$rows = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$sum  = 0;

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$sum += (int) $row['Data_length'] + (int) $row['Index_length'];
			}
		}

		return array(
			'total_bytes' => $sum,
			'total_human' => size_format( $sum ),
		);
	}
}
