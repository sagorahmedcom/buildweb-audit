<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DiskSpace extends AbstractCheck {
	const ID     = 'env.disk_space';
	const TITLE  = 'Disk space';
	const WEIGHT = 5;
	const WHY    = 'A full disk breaks uploads, updates and sometimes the database.';
	const ADVICE = 'Remove old backups and logs, or upgrade the hosting plan.';
	public function run( Context $ctx ): CheckResult {
		if ( ! function_exists( 'disk_free_space' ) ) {
			return $this->skip( 'disk functions are disabled' );
		}
		$free = @disk_free_space( ABSPATH ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( false === $free ) {
			return $this->skip( 'free space could not be read' );
		}
		$text = size_format( $free ) . ' free on the volume.';
		return $free < Env::threshold( 'disk_free', GB_IN_BYTES ) ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
