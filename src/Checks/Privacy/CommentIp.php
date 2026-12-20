<?php
namespace BuildWeb\Audit\Checks\Privacy;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CommentIp extends AbstractCheck {
	const ID     = 'privacy.comment_ip';
	const TITLE  = 'Comment IP retention';
	const WEIGHT = 2;
	const WHY    = 'Keeping IP addresses forever is personal data you may not need.';
	const ADVICE = 'Anonymise old comment IPs or filter pre_comment_user_ip.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_author_IP <> '' AND comment_date_gmt < %s", gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS ) ) );
		return $n ? $this->issue( 'notice', "$n comments older than a year still store an IP address." ) : $this->pass( 'No old IP addresses.' );
	}
}
