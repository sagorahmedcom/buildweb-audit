<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Opcache extends AbstractCheck {
	const ID     = 'env.opcache';
	const TITLE  = 'OPcache';
	const WEIGHT = 5;
	const WHY    = 'Without OPcache, PHP recompiles every file on every request.';
	const ADVICE = 'Enable OPcache in the hosting PHP settings.';
	public function run( Context $ctx ): CheckResult {
		if ( 'cli' === PHP_SAPI ) {
			return $this->skip( 'cannot be measured from the command line' );
		}
		return filter_var( ini_get( 'opcache.enable' ), FILTER_VALIDATE_BOOLEAN ) ? $this->pass( 'Enabled.' ) : $this->issue( 'warning', 'OPcache is off.' );
	}
}
