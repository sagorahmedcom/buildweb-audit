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

class Sessions extends WocCheck {
	const ID     = 'woc.sessions';
	const TITLE  = 'Session table';
	const WEIGHT = 4;
	const WHY    = 'Expired sessions that are never cleared bloat the database.';
	const ADVICE = 'Run WooCommerce > Status > Tools > Clear customer sessions, and check cron.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$t = $wpdb->prefix . 'woocommerce_sessions';
		if ( ! Env::table_exists( $t ) ) {
			return $this->skip( 'session table not found' );
		}
		$total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" );
		$expired = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE session_expiry < %d", time() ) );
		$text    = "$total sessions, $expired expired.";
		return ( $expired > 1000 || $total > 20000 ) ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
