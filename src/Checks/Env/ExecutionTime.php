<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ExecutionTime extends AbstractCheck {
	const ID     = 'env.max_execution_time';
	const TITLE  = 'Maximum execution time';
	const WEIGHT = 2;
	const WHY    = 'Short limits make imports, updates and backups fail part way.';
	const ADVICE = 'Set max_execution_time to 60 or more.';
	public function run( Context $ctx ): CheckResult {
		$t    = (int) ini_get( 'max_execution_time' );
		$text = $t ? $t . ' seconds' : 'unlimited';
		return ( $t && $t < 30 ) ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
