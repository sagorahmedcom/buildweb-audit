<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class RevisionLimit extends AbstractCheck {
	const ID     = 'db.revision_limit';
	const TITLE  = 'Revision limit';
	const WEIGHT = 2;
	const WHY    = 'Without a limit, revisions grow forever.';
	public function run( Context $ctx ): CheckResult {
		$limited = ( true !== WP_POST_REVISIONS && WP_POST_REVISIONS >= 0 ) || in_array( 'limit_revisions', \BuildWeb\Audit\Fixes\Hardening::enabled(), true );
		return $limited ? $this->pass( 'Revisions are limited.' ) : $this->issue( 'notice', 'WP_POST_REVISIONS is unlimited.', array( 'fix' => FixPlan::bounded( 'enable_hardening', array( 'toggle' => 'limit_revisions' ) ) ) );
	}
}
