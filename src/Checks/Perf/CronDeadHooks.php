<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CronDeadHooks extends AbstractCheck {
	const ID     = 'perf.cron_dead_hooks';
	const TITLE  = 'Cron events nothing listens to';
	const WEIGHT = 3;
	const WHY    = 'Events left by removed plugins still wake WordPress up.';
	public function run( Context $ctx ): CheckResult {
		$out = array();
		foreach ( array_unique( wp_list_pluck( \BuildWeb\Audit\Fixes\UnscheduleDuplicateCron::events(), 'hook' ) ) as $hook ) {
			if ( ! has_action( $hook ) && 0 !== strpos( $hook, 'bwa_' ) && 0 !== strpos( $hook, 'wp_' ) ) {
				$out[] = $this->finding(
					'notice',
					"Nothing is hooked to $hook on this request. Some plugins only hook in wp-admin, so confirm before removing.",
					array(
						'subject' => $hook,
						'fix'     => FixPlan::bounded( 'unschedule_dead_cron', array( 'hook' => (string) $hook ), 'needs_review' ),
					)
				);
			}
		}
		return $this->result( $out, 'Every event has a listener.' );
	}
}
