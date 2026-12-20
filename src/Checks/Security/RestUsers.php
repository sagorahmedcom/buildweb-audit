<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class RestUsers extends AbstractCheck {
	const ID       = 'security.rest_user_enumeration';
	const TITLE    = 'User list over REST';
	const WEIGHT   = 5;
	const REQUIRES = array( 'page' );
	const WHY      = 'A public user list gives attackers the usernames.';
	public function run( Context $ctx ): CheckResult {
		$res = $ctx->fetcher->get( rest_url( 'wp/v2/users' ) );
		if ( 200 === $res['code'] && false !== strpos( $res['body'], '"slug"' ) ) {
			return $this->issue( 'warning', 'Visitors can list users.', array( 'fix' => FixPlan::bounded( 'enable_hardening', array( 'toggle' => 'rest_users_off' ), 'needs_review' ) ) );
		}
		return in_array( $res['code'], array( 200, 401, 403, 404 ), true ) ? $this->pass( 'Not listed.' ) : $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
	}
}
