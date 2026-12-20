<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OrphanVariations extends WocCheck {
	const ID     = 'woc.orphan_variations';
	const TITLE  = 'Orphaned variations';
	const WEIGHT = 4;
	const WHY    = 'Variations without a parent product slow queries and can appear in feeds.';
	const ADVICE = 'Use WooCommerce > Status > Tools > Delete orphaned variations.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} v LEFT JOIN {$wpdb->posts} p ON p.ID = v.post_parent WHERE v.post_type = 'product_variation' AND p.ID IS NULL" );
		return $n ? $this->issue( 'warning', "$n orphaned variations (orphaned meta is covered by db.orphaned_meta)." ) : $this->pass( 'None.' );
	}
}
