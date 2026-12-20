<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CacheExclusions extends WocCheck {
	const ID       = 'woc.cache_exclusions';
	const TITLE    = 'Cart and checkout caching';
	const WEIGHT   = 9;
	const REQUIRES = array( 'page' );
	const WHY      = 'A cached cart or checkout can show one customer another customer\'s data.';
	const ADVICE   = 'Exclude cart, checkout and my-account from every cache layer.';
	public function run( Context $ctx ): CheckResult {
		$bad  = array();
		$seen = 0;
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$id  = (int) get_option( "woocommerce_{$page}_page_id" );
			$res = $id ? $ctx->fetcher->get( get_permalink( $id ) ) : null;
			if ( ! $res || 200 !== $res['code'] ) {
				continue;
			}
			++$seen;
			foreach ( array( 'x-cache', 'x-litespeed-cache', 'cf-cache-status', 'x-proxy-cache' ) as $h ) {
				if ( preg_match( '/\bhit\b/i', (string) ( is_array( $res['headers'][ $h ] ?? '' ) ? '' : $res['headers'][ $h ] ?? '' ) ) ) {
					$bad[] = "$page ($h: HIT)";
				}
			}
		}
		if ( ! $seen ) {
			return $this->skip( 'shop pages could not be fetched' );
		}
		return $bad ? $this->issue( 'critical', 'Served from cache: ' . implode( ', ', $bad ) ) : $this->pass( "$seen shop pages not served from cache." );
	}
}
