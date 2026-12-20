<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class RequiredPages extends WocCheck {
	const ID     = 'woc.required_pages';
	const TITLE  = 'Required shop pages';
	const WEIGHT = 8;
	const WHY    = 'A missing checkout or account page stops sales.';
	const ADVICE = 'Use WooCommerce > Status > Tools > Create default pages, or assign them in settings.';
	public function run( Context $ctx ): CheckResult {
		$missing = array();
		foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
			$id = (int) get_option( "woocommerce_{$page}_page_id" );
			if ( ! $id || 'publish' !== get_post_status( $id ) ) {
				$missing[] = $page;
			}
		}
		return $missing ? $this->issue( 'critical', 'Not assigned or unpublished: ' . implode( ', ', $missing ) ) : $this->pass( 'All assigned and published.' );
	}
}
