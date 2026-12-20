<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ScheduledAudit extends AbstractCheck {
	const ID     = 'ops.scheduled_audit';
	const TITLE  = 'Scheduled audit';
	const WEIGHT = 1;
	const WHY    = 'Problems are cheaper to fix when noticed early.';
	const ADVICE = 'Choose a schedule under BuildWeb Audit > Settings.';
	public function run( Context $ctx ): CheckResult {
		return \BuildWeb\Audit\Data\Settings::get( 'schedule' ) ? $this->pass( 'Scheduled.' ) : $this->issue( 'notice', 'No scheduled audit.' );
	}
}
