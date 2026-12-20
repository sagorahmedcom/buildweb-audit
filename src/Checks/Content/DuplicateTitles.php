<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DuplicateTitles extends AbstractCheck {
	const ID     = 'content.duplicate_titles';
	const TITLE  = 'Duplicate titles';
	const WEIGHT = 4;
	const WHY    = 'Identical titles confuse readers and search engines.';
	const ADVICE = 'Give each page a distinct title.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$rows = (array) $wpdb->get_results( "SELECT post_title, COUNT(*) AS c FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND post_title <> '' GROUP BY post_title HAVING COUNT(*) > 1 LIMIT 50" );
		$list = array();
		foreach ( $rows as $r ) {
			$list[] = "{$r->post_title} ({$r->c})";
		}
		return $list ? $this->issue( 'warning', self::sample( $list ) ) : $this->pass( 'Titles are unique.' );
	}
}
