<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Backup extends AbstractCheck {
	const ID     = 'ops.backup';
	const TITLE  = 'Backups';
	const WEIGHT = 9;
	const WHY    = 'Without a recent backup, one mistake or attack can be permanent.';
	const ADVICE = 'Schedule off-site backups and test a restore.';
	public function run( Context $ctx ): CheckResult {
		$found = array_intersect( $ctx->active_slugs(), array( 'updraftplus', 'backwpup', 'duplicator', 'all-in-one-wp-migration', 'wpvivid-backuprestore', 'backupbuddy', 'blogvault-real-time-backup', 'jetpack' ) );
		if ( ! $found ) {
			return $this->issue( 'warning', 'No backup plugin found (host backups are not visible from here).' );
		}
		$last = get_option( 'updraft_last_backup' );
		if ( in_array( 'updraftplus', $found, true ) ) {
			$time = (int) ( $last['backup_time'] ?? 0 );
			if ( ! $time || $time < time() - 8 * DAY_IN_SECONDS ) {
				return $this->issue( 'warning', $time ? 'Last backup ' . gmdate( 'Y-m-d', $time ) : 'UpdraftPlus has not run a backup.' );
			}
			return $this->pass( 'Last backup ' . gmdate( 'Y-m-d', $time ) );
		}
		return $this->pass( implode( ', ', $found ) . ' (last run cannot be read).' );
	}
}
