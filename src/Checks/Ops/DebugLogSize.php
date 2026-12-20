<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DebugLogSize extends AbstractCheck {
	const ID     = 'ops.debug_log_size';
	const TITLE  = 'debug.log size';
	const WEIGHT = 3;
	const WHY    = 'A huge log fills the disk and points to repeating errors.';
	const ADVICE = 'Fix the repeating errors, then truncate the log.';
	public function run( Context $ctx ): CheckResult {
		$file = Env::debug_log();
		$size = is_file( $file ) ? filesize( $file ) : 0;
		return $size > Env::threshold( 'debug_log_bytes', 10 * MB_IN_BYTES ) ? $this->issue( 'warning', size_format( $size, 1 ) ) : $this->pass( $size ? size_format( $size ) : 'No log.' );
	}
}
