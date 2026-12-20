<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class GatewayTestMode extends WocCheck {
	const ID     = 'woc.gateway_test_mode';
	const TITLE  = 'Payment gateway test mode';
	const WEIGHT = 10;
	const WHY    = 'Test mode on a live store means no money is collected.';
	const ADVICE = 'Switch the gateway to live mode with live keys.';
	public function run( Context $ctx ): CheckResult {
		if ( 'production' !== $ctx->environment || Env::is_non_production( $ctx ) ) {
			return $this->skip( 'not a production site' );
		}
		$test = array();
		foreach ( WC()->payment_gateways()->payment_gateways() as $id => $g ) {
			if ( 'yes' === $g->enabled && ( 'yes' === $g->get_option( 'testmode' ) || 'yes' === $g->get_option( 'test_mode' ) || 'yes' === $g->get_option( 'sandbox' ) ) ) {
				$test[] = $id;
			}
		}
		return $test ? $this->issue( 'critical', 'In test mode: ' . implode( ', ', $test ) ) : $this->pass( 'No enabled gateway reports test mode.' );
	}
}
