<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

/** Prunes old runs. Approvals and the fix log are the audit trail and are kept. */
final class Retention {
	public static function prune() {
		global $wpdb;
		$keep = (int) Settings::get( 'retention' );
		$ids  = (array) $wpdb->get_col( 'SELECT run_id FROM ' . Schema::table( 'runs' ) . ' ORDER BY run_id DESC' ); // phpcs:ignore WordPress.DB
		foreach ( array_slice( $ids, $keep ) as $id ) {
			Runs::delete( $id );
		}
		Approvals::expire();
	}
}
