<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class StalePosts extends AbstractCheck {
	const ID     = 'content.stale_posts';
	const TITLE  = 'Outdated posts';
	const WEIGHT = 3;
	const WHY    = 'Content untouched for years is often wrong.';
	const ADVICE = 'Review and update or retire old posts.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_modified_gmt < %s", gmdate( 'Y-m-d H:i:s', time() - 3 * YEAR_IN_SECONDS ) ) );
		return $n ? $this->issue( 'notice', "$n posts not updated for 3+ years." ) : $this->pass( 'None.' );
	}
}
