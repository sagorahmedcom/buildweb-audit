<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Redirects extends AbstractCheck {
	const ID       = 'seo.redirect_chains';
	const TITLE    = 'Redirect chains and loops';
	const WEIGHT   = 4;
	const COST     = 'heavy';
	const REQUIRES = array( 'page' );
	const WHY      = 'Each extra redirect adds delay and loses some ranking signal.';
	const ADVICE   = 'Point old URLs straight at their final address.';
	public function run( Context $ctx ): CheckResult {
		$bad  = array();
		$urls = \BuildWeb\Audit\Core\UrlSampler::crawl_set( \BuildWeb\Audit\Data\Settings::get( 'crawl_limit' ) );
		foreach ( $urls as $url ) {
			$next = $url;
			$hops = 0;
			while ( $hops < 5 ) {
				$res = $ctx->fetcher->get( $next, 0, false );
				if ( $res['code'] < 300 || $res['code'] >= 400 || empty( $res['headers']['location'] ) ) {
					break;
				}
				$next = (string) ( is_array( $res['headers']['location'] ) ? end( $res['headers']['location'] ) : $res['headers']['location'] );
				++$hops;
				if ( 0 !== strpos( $next, home_url() ) ) {
					break;
				}
			}
			if ( $hops > 1 ) {
				$bad[] = wp_make_link_relative( $url ) . " ($hops hops)";
			}
		}
		$note = 'Sampled ' . count( $urls ) . ' URLs, not a full crawl.';
		return $bad ? $this->issue( 'warning', self::sample( $bad ) . '. ' . $note ) : $this->pass( "No chains. $note" );
	}
}
