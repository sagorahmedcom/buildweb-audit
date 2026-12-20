<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MyisamTables extends AbstractCheck {
	const ID     = 'db.myisam_tables';
	const TITLE  = 'MyISAM tables';
	const WEIGHT = 5;
	const WHY    = 'MyISAM locks whole tables on writes and can corrupt after a crash.';
	const ADVICE = 'Back up, then convert each listed table with ALTER TABLE ... ENGINE=InnoDB.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
		if ( ! $rows || ! isset( $rows[0]->Engine ) ) {
			return $this->skip( 'table status is not available' );
		}
		$bad = array();
		foreach ( $rows as $r ) {
			if ( 'MyISAM' === $r->Engine ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName
				$bad[] = $r->Name; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			}
		}
		return $bad ? $this->issue( 'warning', self::sample( $bad ), array( 'metrics' => array( 'tables' => $bad ) ) ) : $this->pass( 'No MyISAM tables.' );
	}
}
