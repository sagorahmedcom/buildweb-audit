<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DebugLog extends AbstractCheck {
	const ID       = 'security.debug_log';
	const TITLE    = 'Public debug.log';
	const WEIGHT   = 8;
	const REQUIRES = array( 'page' );
	const WHY      = 'A readable debug log leaks paths, queries and sometimes personal data.';
	const ADVICE   = 'Delete the file, move the log outside the web root or block access to it.';
	public function run( Context $ctx ): CheckResult {
		if ( ! file_exists( WP_CONTENT_DIR . '/debug.log' ) ) {
			return $this->pass( 'No debug.log in wp-content.' );
		}
		$res = $ctx->fetcher->get( content_url( 'debug.log' ) );
		if ( 200 === $res['code'] ) {
			return $this->issue( 'critical', 'wp-content/debug.log can be downloaded.' );
		}
		return $res['code'] ? $this->pass( 'Exists but is not downloadable.' ) : $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
	}
}
