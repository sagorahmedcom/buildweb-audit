<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AdminUsername extends AbstractCheck {
	const ID     = 'security.admin_username';
	const TITLE  = 'User named admin';
	const WEIGHT = 6;
	const WHY    = 'Attackers try the username admin first.';
	const ADVICE = 'Create a new administrator, reassign content, then delete the admin user.';
	const RISK   = 'migration_required';
	public function run( Context $ctx ): CheckResult {
		return username_exists( 'admin' ) ? $this->issue( 'warning', 'A user named admin exists.' ) : $this->pass( 'No admin user.' );
	}
}
