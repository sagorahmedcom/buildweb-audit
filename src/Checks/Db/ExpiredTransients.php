<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ExpiredTransients extends AbstractCheck {
	const ID     = 'db.expired_transients';
	const TITLE  = 'Expired transients';
	const WEIGHT = 4;
	const WHY    = 'Expired cache entries left in the options table make it larger for no benefit.';
	public function run( Context $ctx ): CheckResult {
		$n = (int) ( count( \BuildWeb\Audit\Fixes\DeleteExpiredTransients::names( time() ) ) / 2 );
		if ( ! $n ) {
			return $this->pass( 'No expired transients.' );
		}
		return $this->issue(
			$n > Env::threshold( 'expired_transients', 500 ) ? 'warning' : 'notice',
			"$n expired transients still stored.",
			array(
				'subject' => 'wp_options',
				'metrics' => array( 'count' => $n ),
				'fix'     => FixPlan::bounded( 'delete_expired_transients', array() ),
			)
		);
	}
}
