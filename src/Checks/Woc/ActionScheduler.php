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

class ActionScheduler extends WocCheck {
	const ID     = 'woc.action_scheduler_backlog';
	const TITLE  = 'Action Scheduler backlog';
	const WEIGHT = 10;
	const WHY    = 'A backlog of queued actions is a common cause of runaway cron and 503 errors.';
	const ADVICE = 'Open WooCommerce > Status > Scheduled Actions, find the failing hook and fix its plugin before clearing the queue.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$t = $wpdb->prefix . 'actionscheduler_actions';
		if ( ! Env::table_exists( $t ) ) {
			return $this->skip( 'Action Scheduler tables not found' );
		}
		$now      = gmdate( 'Y-m-d H:i:s' );
		$pending  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE status = 'pending' AND scheduled_date_gmt < %s", $now ) );
		$failed   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'failed'" );
		$oldest   = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(scheduled_date_gmt) FROM $t WHERE status = 'pending' AND scheduled_date_gmt < %s", $now ) );
		$frequent = (array) $wpdb->get_col( $wpdb->prepare( "SELECT hook FROM $t WHERE scheduled_date_gmt > %s GROUP BY hook HAVING COUNT(*) > 48", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
		$text     = "$pending past due, $failed failed" . ( $oldest ? ", oldest due $oldest" : '' ) . ( $frequent ? '; very frequent: ' . self::sample( $frequent ) : '' ) . '.';
		if ( $pending > 1000 || ( $oldest && strtotime( $oldest . ' UTC' ) < time() - DAY_IN_SECONDS && $pending > 50 ) ) {
			return $this->issue( 'critical', $text, array( 'subject' => 'pending' ) );
		}
		return ( $pending > 100 || $failed > 100 || $frequent ) ? $this->issue( 'warning', $text, array( 'subject' => 'pending' ) ) : $this->pass( $text );
	}
}
