<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Hpos extends WocCheck {
	const ID     = 'woc.hpos';
	const TITLE  = 'High-Performance Order Storage';
	const WEIGHT = 6;
	const WHY    = 'HPOS is much faster; a half-finished migration keeps two copies in sync.';
	const ADVICE = 'Finish the order data migration under WooCommerce > Settings > Advanced > Features.';
	const RISK   = 'migration_required';
	public function run( Context $ctx ): CheckResult {
		$on   = 'yes' === get_option( 'woocommerce_custom_orders_table_enabled' );
		$sync = 'yes' === get_option( 'woocommerce_custom_orders_table_data_sync_enabled' );
		if ( $sync ) {
			return $this->issue( 'warning', 'Compatibility sync is on: orders are stored twice.' );
		}
		return $on ? $this->pass( 'Enabled.' ) : $this->issue( 'notice', 'Orders are still stored as posts.' );
	}
}
