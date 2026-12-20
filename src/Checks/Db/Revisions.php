<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Revisions extends AbstractCheck {
	const ID     = 'db.revisions';
	const TITLE  = 'Revision bloat';
	const WEIGHT = 5;
	const WHY    = 'Thousands of old revisions inflate the posts table and backups.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" );
		$worst = (int) $wpdb->get_var( "SELECT COUNT(*) AS c FROM {$wpdb->posts} WHERE post_type = 'revision' GROUP BY post_parent ORDER BY c DESC LIMIT 1" );
		$text  = "$total revisions; most on one post: $worst.";
		if ( $total <= Env::threshold( 'revisions_total', 500 ) && $worst <= Env::threshold( 'revisions_per_post', 30 ) ) {
			return $this->pass( $text );
		}
		return $this->issue(
			'warning',
			$text,
			array(
				'subject' => 'wp_posts',
				'metrics' => array(
					'total'        => $total,
					'max_per_post' => $worst,
				),
				'fix'     => FixPlan::bounded( 'delete_revisions', array( 'keep' => 10 ), 'needs_review' ),
			)
		);
	}
}
