<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Xmlrpc extends AbstractCheck {
	const ID       = 'security.xmlrpc';
	const TITLE    = 'XML-RPC';
	const WEIGHT   = 4;
	const REQUIRES = array( 'page' );
	const WHY      = 'XML-RPC is a common target for password guessing.';
	public function run( Context $ctx ): CheckResult {
		$res = $ctx->fetcher->get( site_url( 'xmlrpc.php' ) );
		if ( 403 === $res['code'] || 404 === $res['code'] ) {
			return $this->pass( 'Blocked.' );
		}
		if ( 405 !== $res['code'] && 200 !== $res['code'] ) {
			return $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
		}
		if ( in_array( 'xmlrpc_off', \BuildWeb\Audit\Fixes\Hardening::enabled(), true ) || ! apply_filters( 'xmlrpc_enabled', true ) ) { // phpcs:ignore
			return $this->pass( 'Authenticated methods are disabled.' );
		}
		return $this->issue( 'warning', 'xmlrpc.php answers.', array( 'fix' => FixPlan::bounded( 'enable_hardening', array( 'toggle' => 'xmlrpc_off' ), 'needs_review' ) ) );
	}
}
