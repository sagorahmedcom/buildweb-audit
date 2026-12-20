<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ScriptDebug extends AbstractCheck {
	const ID     = 'env.script_debug';
	const TITLE  = 'SCRIPT_DEBUG';
	const WEIGHT = 3;
	const WHY    = 'SCRIPT_DEBUG serves unminified core files.';
	const ADVICE = 'Remove SCRIPT_DEBUG from wp-config.php on production.';
	public function run( Context $ctx ): CheckResult {
		return ( 'production' === $ctx->environment && defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? $this->issue( 'warning', 'SCRIPT_DEBUG is on.' ) : $this->pass( 'Off.' );
	}
}
