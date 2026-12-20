<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MemoryLimit extends AbstractCheck {
	const ID     = 'env.memory_limit';
	const TITLE  = 'Memory limit';
	const WHY    = 'A low memory limit causes white screens and failed uploads or updates.';
	const ADVICE = 'Raise memory_limit and WP_MEMORY_LIMIT to at least 256M.';
	public function run( Context $ctx ): CheckResult {
		$php  = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
		$wp   = wp_convert_hr_to_bytes( WP_MEMORY_LIMIT );
		$peak = memory_get_peak_usage( true );
		$text = sprintf( 'PHP %1$s, WP_MEMORY_LIMIT %2$s, peak this request %3$s.', ini_get( 'memory_limit' ), WP_MEMORY_LIMIT, size_format( $peak ) );
		$low  = ( $php > 0 && $php < 128 * MB_IN_BYTES ) || $wp < 64 * MB_IN_BYTES || ( $php > 0 && $peak > $php * 0.8 );
		return $low ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
