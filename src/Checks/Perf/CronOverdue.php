<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CronOverdue extends AbstractCheck {
	const ID     = 'perf.cron_overdue';
	const TITLE  = 'Overdue cron events';
	const WEIGHT = 9;
	const WHY    = 'A cron backlog runs all at once on a visitor request and can cause 503 errors.';
	const ADVICE = 'Set up a real server cron for wp-cron.php and find the events that keep failing.';
	public function run( Context $ctx ): CheckResult {
		$late = array();
		foreach ( \BuildWeb\Audit\Fixes\UnscheduleDuplicateCron::events() as $e ) {
			if ( $e['timestamp'] < time() - Env::threshold( 'cron_late', 10 * MINUTE_IN_SECONDS ) ) {
				$late[] = $e['hook'];
			}
		}
		$n = count( $late );
		if ( ! $n ) {
			return $this->pass( 'Nothing overdue.' );
		}
		return $this->issue( $n > Env::threshold( 'cron_overdue_critical', 20 ) ? 'critical' : 'warning', "$n overdue: " . self::sample( array_unique( $late ) ), array( 'metrics' => array( 'count' => $n ) ) );
	}
}
