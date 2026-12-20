<?php
namespace BuildWeb\Audit\Checks\Privacy;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PrivacyPage extends AbstractCheck {
	const ID     = 'privacy.privacy_page';
	const TITLE  = 'Privacy policy page';
	const WEIGHT = 7;
	const WHY    = 'Most privacy laws require a published policy.';
	const ADVICE = 'Create and publish a privacy policy page, then select it under Settings > Privacy.';
	public function run( Context $ctx ): CheckResult {
		if ( get_privacy_policy_url() ) {
			return $this->pass( 'Set and published.' );
		}
		$page = get_page_by_path( 'privacy-policy' );
		$fix  = ( $page && 'publish' === $page->post_status ) ? FixPlan::bounded(
			'set_option',
			array(
				'name'  => 'wp_page_for_privacy_policy',
				'value' => (string) $page->ID,
			)
		) : null;
		return $this->issue( 'warning', 'No published privacy policy page is selected.', array( 'fix' => $fix ) );
	}
}
