<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DormantUsers extends AbstractCheck {
	const ID     = 'security.dormant_users';
	const TITLE  = 'Dormant privileged users';
	const WEIGHT = 4;
	const WHY    = 'Forgotten accounts keep old passwords.';
	const ADVICE = 'Remove or downgrade accounts that are no longer used.';
	public function run( Context $ctx ): CheckResult {
		// Core keeps no last-login; session tokens and post dates are the evidence.
		$users   = get_users( array( 'role__in' => array( 'administrator', 'editor' ) ) );
		$cut     = time() - YEAR_IN_SECONDS;
		$dormant = array();
		foreach ( $users as $u ) {
			if ( strtotime( $u->user_registered ) > $cut || get_user_meta( $u->ID, 'session_tokens', true ) ) {
				continue;
			}
			$last = get_posts(
				array(
					'author'      => $u->ID,
					'numberposts' => 1,
					'post_type'   => 'any',
					'post_status' => 'any',
				)
			);
			if ( ! $last || strtotime( $last[0]->post_modified_gmt ) < $cut ) {
				$dormant[] = $u->user_login;
			}
		}
		return $dormant ? $this->issue( 'notice', 'No session and no content in 12 months (low confidence): ' . self::sample( $dormant ) ) : $this->pass( 'None found.' );
	}
}
