<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OptionsGrowth extends AbstractCheck {
	const ID     = 'db.options_growth';
	const TITLE  = 'Options table growth';
	const WEIGHT = 2;
	const WHY    = 'A fast-growing options table points to a plugin writing data without cleaning up.';
	const ADVICE = 'Compare the newest option prefixes and find the plugin writing them.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$bytes = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options}" );
		$prev  = \BuildWeb\Audit\Data\Runs::finding( 'db.options_growth:site' );
		$old   = (int) ( $prev['metrics']['bytes'] ?? 0 );
		$text  = size_format( $bytes, 1 ) . ( $old ? ', previously ' . size_format( $old, 1 ) : ', first measurement' );
		if ( $old && $bytes > $old * 1.5 && $bytes - $old > MB_IN_BYTES ) {
			return $this->issue( 'warning', $text, array( 'metrics' => array( 'bytes' => $bytes ) ) );
		}
		return $this->pass( $text, array( 'bytes' => $bytes ) );
	}
}
