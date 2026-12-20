<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

/** Storage only. State transitions are enforced in Approvals\Manager. */
final class Approvals {
	public static function create_pending( array $data ) {
		global $wpdb;
		$data['state']        = 'pending';
		$data['requested_at'] = current_time( 'mysql', true );
		$data['expires_at']   = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
		$wpdb->insert( Schema::table( 'approvals' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function get( $id ) {
		global $wpdb;
		self::expire();
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'approvals' ) . ' WHERE approval_id = %d', $id ), ARRAY_A );
		return $row ? self::decode( $row ) : null;
	}

	public static function in_state( $state, $limit = 50 ) {
		global $wpdb;
		self::expire();
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'approvals' ) . ' WHERE state = %s ORDER BY approval_id DESC LIMIT %d', $state, $limit ), ARRAY_A );
		return array_map( array( self::class, 'decode' ), (array) $rows );
	}

	public static function count_pending() {
		return count( self::in_state( 'pending', 200 ) );
	}

	/** Atomic: succeeds only if the row is still in $from and unexpired. */
	public static function transition( $id, $from, $to, array $extra = array() ) {
		global $wpdb;
		$set    = 'state = %s';
		$values = array( $to );
		if ( isset( $extra['approved_by'] ) ) {
			$set     .= ', approved_by = %d, approved_at = %s';
			$values[] = $extra['approved_by'];
			$values[] = current_time( 'mysql', true );
		}
		array_push( $values, (int) $id, $from, current_time( 'mysql', true ) );
		return 1 === $wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::table( 'approvals' ) . " SET $set WHERE approval_id = %d AND state = %s AND expires_at > %s", $values ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
	}

	public static function expire() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . Schema::table( 'approvals' ) . " SET state = 'expired' WHERE state IN ('pending','approved') AND expires_at <= %s", current_time( 'mysql', true ) ) );
	}

	private static function decode( array $row ) {
		$row['approval_id'] = (int) $row['approval_id'];
		$row['run_id']      = (int) $row['run_id'];
		$row['params']      = json_decode( $row['params'], true );
		$row['preview']     = json_decode( $row['preview'], true );
		return $row;
	}
}
