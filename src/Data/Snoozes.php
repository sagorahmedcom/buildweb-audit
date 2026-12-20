<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class Snoozes {
	public static function add( $finding_id, $reason, $until ) {
		global $wpdb;
		$wpdb->delete( Schema::table( 'snoozes' ), array( 'finding_id' => $finding_id ) );
		$wpdb->insert(
			Schema::table( 'snoozes' ),
			array(
				'finding_id' => $finding_id,
				'reason'     => $reason,
				'snoozed_by' => get_current_user_id(),
				'until_at'   => gmdate( 'Y-m-d H:i:s', $until ),
			)
		);
	}

	public static function active_ids() {
		global $wpdb;
		return (array) $wpdb->get_col( $wpdb->prepare( 'SELECT finding_id FROM ' . Schema::table( 'snoozes' ) . ' WHERE until_at > %s', current_time( 'mysql', true ) ) );
	}
}
