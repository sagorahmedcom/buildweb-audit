<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class StaleDrafts extends AbstractCheck {
	const ID     = 'content.stale_drafts';
	const TITLE  = 'Old drafts';
	const WEIGHT = 1;
	const WHY    = 'Forgotten drafts add clutter.';
	const ADVICE = 'Publish or delete them.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'draft' AND post_type IN ('post','page') AND post_modified_gmt < %s", gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS ) ) );
		return $n ? $this->issue( 'notice', "$n drafts untouched for over a year." ) : $this->pass( 'None.' );
	}
}
