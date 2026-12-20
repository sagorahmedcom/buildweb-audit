<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CartFragments extends WocCheck {
	const ID       = 'woc.cart_fragments';
	const TITLE    = 'Cart fragments';
	const WEIGHT   = 4;
	const REQUIRES = array( 'page' );
	const WHY      = 'The cart fragments script makes an uncached request on every page view.';
	const ADVICE   = 'Dequeue wc-cart-fragments where no live mini cart is shown.';
	public function run( Context $ctx ): CheckResult {
		foreach ( $ctx->pages() as $url => $res ) {
			if ( false !== strpos( $res['body'], 'cart-fragments' ) ) {
				return $this->issue( 'notice', 'Loaded on ' . wp_make_link_relative( $url ) );
			}
		}
		return $this->pass( 'Not loaded on sampled pages.' );
	}
}
