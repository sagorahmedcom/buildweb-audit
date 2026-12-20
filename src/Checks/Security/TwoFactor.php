<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class TwoFactor extends AbstractCheck {
	const ID     = 'security.two_factor';
	const TITLE  = 'Two-factor authentication';
	const WEIGHT = 6;
	const WHY    = 'A second factor stops stolen passwords from working.';
	const ADVICE = 'Enable two-factor for all administrators.';
	public function run( Context $ctx ): CheckResult {
		$found = array_intersect( $ctx->active_slugs(), array( 'two-factor', 'wordfence', 'wp-2fa', 'two-factor-authentication', 'miniorange-2-factor-authentication', 'better-wp-security' ) );
		return $found ? $this->pass( 'Available via ' . implode( ', ', $found ) ) : $this->issue( 'notice', 'No two-factor option found for administrators.' );
	}
}
