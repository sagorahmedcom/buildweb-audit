<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class LookupTables extends WocCheck {
	const ID     = 'woc.lookup_tables';
	const TITLE  = 'Order lookup table size';
	const WEIGHT = 2;
	const WHY    = 'Very large lookup tables slow reports.';
	const ADVICE = 'Review analytics retention.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$sizes = array();
		foreach ( array( 'wc_order_stats', 'wc_order_product_lookup', 'wc_customer_lookup', 'wc_product_meta_lookup' ) as $name ) {
			$t = $wpdb->prefix . $name;
			if ( Env::table_exists( $t ) ) {
				$sizes[ $name ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" );
			}
		}
		if ( ! $sizes ) {
			return $this->skip( 'lookup tables not found' );
		}
		$lines = array();
		foreach ( $sizes as $k => $v ) {
			$lines[] = "$k: $v";
		}
		return max( $sizes ) > 1000000 ? $this->issue( 'notice', implode( ', ', $lines ) ) : $this->pass( implode( ', ', $lines ), $sizes );
	}
}
