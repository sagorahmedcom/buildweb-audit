<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AdminCount extends AbstractCheck {
	const ID     = 'security.admin_count';
	const TITLE  = 'Number of administrators';
	const WEIGHT = 4;
	const WHY    = 'Every administrator account is another way in.';
	const ADVICE = 'Lower the role of accounts that do not manage the site.';
	public function run( Context $ctx ): CheckResult {
		$n = count(
			get_users(
				array(
					'role'   => 'administrator',
					'fields' => 'ID',
				)
			)
		);
		return $n > Env::threshold( 'admin_count', 4 ) ? $this->issue( 'warning', "$n administrators." ) : $this->pass( "$n administrators." );
	}
}
