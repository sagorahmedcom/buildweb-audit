<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class TrashSpam extends AbstractCheck {
	const ID     = 'db.trash_spam';
	const TITLE  = 'Trash and spam';
	const WEIGHT = 2;
	const WHY    = 'Spam comments and trashed posts accumulate in the database.';
	const ADVICE = 'Empty the post trash after checking nothing is needed.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$spam  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash')" );
		$trash = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'trash'" );
		$out   = array();
		if ( $spam > Env::threshold( 'spam_comments', 50 ) ) {
			$out[] = $this->finding(
				'notice',
				"$spam spam or trashed comments.",
				array(
					'subject' => 'comments',
					'fix'     => FixPlan::bounded( 'delete_spam_comments', array() ),
				)
			);
		}
		if ( $trash > Env::threshold( 'trashed_posts', 100 ) ) {
			$out[] = $this->finding( 'notice', "$trash trashed posts.", array( 'subject' => 'posts' ) );
		}
		return $this->result( $out, "$spam spam comments, $trash trashed posts." );
	}
}
