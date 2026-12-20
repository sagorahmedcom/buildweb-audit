<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class EnvironmentIndicators extends AbstractCheck {
	const ID     = 'ops.environment_indicators';
	const TITLE  = 'Environment mismatch';
	const WEIGHT = 4;
	const WHY    = 'A test site configured as production sends real emails and takes real payments.';
	const ADVICE = 'Set WP_ENVIRONMENT_TYPE correctly in wp-config.php.';
	public function run( Context $ctx ): CheckResult {
		$host      = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$test_host = (bool) preg_match( '#^(test|staging|stage|dev)\.#', $host );
		if ( $test_host && 'production' === $ctx->environment ) {
			return $this->issue( 'warning', "$host looks like a test site but the environment is production." );
		}
		if ( ! $test_host && in_array( $ctx->environment, array( 'staging', 'development' ), true ) && false === strpos( $host, 'local' ) ) {
			return $this->issue( 'notice', "Environment is {$ctx->environment} on $host." );
		}
		return $this->pass( "{$ctx->environment} on $host" );
	}
}
