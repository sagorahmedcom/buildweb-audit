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

class FailedQueue extends WocCheck {
	const ID     = 'woc.queue_failures';
	const TITLE  = 'Failed WooCommerce jobs';
	const WEIGHT = 6;
	const WHY    = 'Failed jobs mean webhooks, emails or stock updates did not happen.';
	const ADVICE = 'Read the failure messages in Scheduled Actions and fix the cause.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$t = $wpdb->prefix . 'actionscheduler_actions';
		if ( ! Env::table_exists( $t ) ) {
			return $this->skip( 'Action Scheduler tables not found' );
		}
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE status = 'failed' AND hook LIKE %s AND scheduled_date_gmt > %s", '%woocommerce%', gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS ) ) );
		return $n ? $this->issue( 'warning', "$n failed in the last 7 days." ) : $this->pass( 'None in the last 7 days.' );
	}
}
