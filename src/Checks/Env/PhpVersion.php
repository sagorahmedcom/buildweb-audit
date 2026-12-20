<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PhpVersion extends AbstractCheck {
	const ID     = 'env.php_version';
	const TITLE  = 'PHP version';
	const WEIGHT = 8;
	const WHY    = 'An end-of-life PHP version gets no security fixes and runs slower.';
	const ADVICE = 'Upgrade PHP in the hosting panel after testing the site on the new version.';
	public function run( Context $ctx ): CheckResult {
		if ( version_compare( PHP_VERSION, Env::threshold( 'php_critical', '8.1' ), '<' ) ) {
			return $this->issue( 'critical', 'PHP ' . PHP_VERSION . ' is end of life.' );
		}
		if ( version_compare( PHP_VERSION, Env::threshold( 'php_warning', '8.3' ), '<' ) ) {
			return $this->issue( 'notice', 'PHP ' . PHP_VERSION . ' is in or near security-only support.' );
		}
		return $this->pass( 'PHP ' . PHP_VERSION );
	}
}
