<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MetaIndexes extends AbstractCheck {
	const ID     = 'db.meta_indexes';
	const TITLE  = 'Meta table indexes';
	const WEIGHT = 7;
	const WHY    = 'Missing indexes make every meta lookup scan the whole table.';
	const ADVICE = 'Recreate the standard WordPress indexes on the listed columns after a backup.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$want    = array(
			$wpdb->postmeta    => array( 'post_id', 'meta_key' ),
			$wpdb->usermeta    => array( 'user_id', 'meta_key' ),
			$wpdb->termmeta    => array( 'term_id', 'meta_key' ),
			$wpdb->commentmeta => array( 'comment_id', 'meta_key' ),
		);
		$missing = array();
		foreach ( $want as $table => $cols ) {
			$rows = (array) $wpdb->get_results( "SHOW INDEX FROM `$table`" );
			if ( ! $rows ) {
				return $this->skip( 'index information is not available' );
			}
			foreach ( array_diff( $cols, wp_list_pluck( $rows, 'Column_name' ) ) as $col ) {
				$missing[] = "$table.$col";
			}
		}
		return $missing ? $this->issue( 'warning', 'Missing: ' . implode( ', ', $missing ) ) : $this->pass( 'Standard indexes present.' );
	}
}
