<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OrphanedMeta extends AbstractCheck {
	const ID     = 'db.orphaned_meta';
	const TITLE  = 'Orphaned meta rows';
	const WEIGHT = 5;
	const WHY    = 'Meta rows whose post, comment, term or user is gone only slow queries and backups.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$out = array();
		foreach ( array( 'post', 'comment', 'term', 'user' ) as $type ) {
			$n = (int) $wpdb->get_var( 'SELECT COUNT(*) ' . \BuildWeb\Audit\Fixes\DeleteOrphanedMeta::from_sql( $type ) );
			if ( $n ) {
				$out[] = $this->finding(
					$n > Env::threshold( 'orphaned_meta', 1000 ) ? 'warning' : 'notice',
					"$n orphaned {$type} meta rows.",
					array(
						'subject' => $type . 'meta',
						'metrics' => array( 'rows' => $n ),
						'fix'     => FixPlan::bounded( 'delete_orphaned_meta', array( 'type' => $type ) ),
					)
				);
			}
		}
		return $this->result( $out, 'No orphaned meta.' );
	}
}
