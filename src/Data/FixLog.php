<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class FixLog {
	public static function add( array $data ) {
		global $wpdb;
		$data['applied_at'] = current_time( 'mysql', true );
		$wpdb->insert( Schema::table( 'fix_log' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function update( $id, array $data ) {
		global $wpdb;
		$wpdb->update( Schema::table( 'fix_log' ), $data, array( 'id' => (int) $id ) );
	}

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'fix_log' ) . ' WHERE id = %d', $id ), ARRAY_A );
	}

	public static function all( $limit = 50 ) {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, finding_id, strategy, applied_by, applied_via, applied_at, reverted_at FROM ' . Schema::table( 'fix_log' ) . ' ORDER BY id DESC LIMIT %d', $limit ), ARRAY_A );
	}

	/** Marks reverted only once. */
	public static function claim_revert( $id ) {
		global $wpdb;
		return 1 === $wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::table( 'fix_log' ) . ' SET reverted_at = %s WHERE id = %d AND reverted_at IS NULL', current_time( 'mysql', true ), $id ) );
	}
}
