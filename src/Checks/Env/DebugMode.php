<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DebugMode extends AbstractCheck {
	const ID     = 'env.debug_mode';
	const TITLE  = 'Debug mode';
	const WEIGHT = 7;
	const WHY    = 'Debug output on a live site shows file paths and errors to visitors.';
	const ADVICE = 'In wp-config.php set WP_DEBUG_DISPLAY to false (or WP_DEBUG to false) on production.';
	public function run( Context $ctx ): CheckResult {
		if ( 'production' !== $ctx->environment || Env::is_non_production( $ctx ) ) {
			return $this->pass( 'Not a production site.' );
		}
		if ( WP_DEBUG && WP_DEBUG_DISPLAY ) {
			return $this->issue( 'critical', 'WP_DEBUG and WP_DEBUG_DISPLAY are on in production.' );
		}
		return WP_DEBUG ? $this->issue( 'notice', 'WP_DEBUG is on in production.' ) : $this->pass( 'Debug is off.' );
	}
}
