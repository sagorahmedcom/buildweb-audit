<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CronDuplicates extends AbstractCheck {
	const ID     = 'perf.cron_duplicates';
	const TITLE  = 'Duplicate cron events';
	const WEIGHT = 8;
	const WHY    = 'The same job scheduled many times multiplies its load.';
	public function run( Context $ctx ): CheckResult {
		$counts = array_count_values( wp_list_pluck( \BuildWeb\Audit\Fixes\UnscheduleDuplicateCron::duplicates(), 'hook' ) );
		$out    = array();
		foreach ( $counts as $hook => $n ) {
			$out[] = $this->finding(
				$n > 10 ? 'critical' : 'warning',
				"$n extra registrations of $hook.",
				array(
					'subject' => $hook,
					'metrics' => array( 'extra' => $n ),
					'fix'     => FixPlan::bounded( 'unschedule_duplicate_cron', array( 'hook' => (string) $hook ), 'needs_review' ),
				)
			);
		}
		return $this->result( $out, 'No duplicate recurring events.' );
	}
}
