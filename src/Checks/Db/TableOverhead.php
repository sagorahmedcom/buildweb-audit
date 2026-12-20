<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class TableOverhead extends AbstractCheck {
	const ID     = 'db.table_overhead';
	const TITLE  = 'Table overhead';
	const WEIGHT = 2;
	const WHY    = 'Unused space left after deletes wastes disk and slows backups.';
	const ADVICE = 'Run OPTIMIZE TABLE in a quiet period after a backup.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
		if ( ! $rows || ! isset( $rows[0]->Data_free ) ) {
			return $this->skip( 'table status is not available' );
		}
		$free = array_sum( wp_list_pluck( $rows, 'Data_free' ) );
		$text = size_format( $free ) . ' reclaimable.';
		return $free > Env::threshold( 'table_overhead', 100 * MB_IN_BYTES ) ? $this->issue( 'notice', $text ) : $this->pass( $text );
	}
}
