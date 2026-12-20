<?php
namespace BuildWeb\Audit\Checks\Vitals;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Mobile extends AbstractCheck {
	const ID       = 'vitals.mobile';
	const TITLE    = 'Core Web Vitals (mobile)';
	const WEIGHT   = 10;
	const COST     = 'heavy';
	const REQUIRES = array( 'ext' );
	const STRATEGY = 'mobile';
	const WHY      = 'LCP, INP and CLS measure how fast and stable the site feels, and search engines use them.';
	const ADVICE   = 'Open the URL in PageSpeed Insights and work through the largest opportunities.';
	public function run( Context $ctx ): CheckResult {
		$key = \BuildWeb\Audit\Data\Settings::get( 'pagespeed_key' );
		if ( ! $key ) {
			return $this->skip( 'no API key configured' );
		}
		$out = array();
		$ok  = 0;
		foreach ( array_slice( $ctx->urls, 0, (int) Env::threshold( 'pagespeed_urls', 3 ) ) as $url ) {
			$res    = wp_remote_get(
				add_query_arg(
					array(
						'url'      => rawurlencode( $url ),
						'strategy' => static::STRATEGY,
						'category' => 'performance',
						'key'      => $key,
					),
					'https://www.googleapis.com/pagespeedonline/v5/runPagespeed'
				),
				array( 'timeout' => 60 )
			);
			$json   = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
			$audits = $json['lighthouseResult']['audits'] ?? null;
			if ( ! $audits ) {
				continue;
			}
			++$ok;
			$lcp    = ( $audits['largest-contentful-paint']['numericValue'] ?? 0 ) / 1000;
			$cls    = $audits['cumulative-layout-shift']['numericValue'] ?? 0;
			$inp    = $json['loadingExperience']['metrics']['INTERACTION_TO_NEXT_PAINT']['percentile'] ?? null;
			$status = ( $lcp > 4 || $cls > 0.25 || $inp > 500 ) ? 'critical' : ( ( $lcp > 2.5 || $cls > 0.1 || $inp > 200 ) ? 'warning' : null );
			if ( $status ) {
				$out[] = $this->finding(
					$status,
					sprintf( '%s: LCP %.1fs, CLS %.2f, INP %s', wp_make_link_relative( $url ), $lcp, $cls, null === $inp ? 'no field data' : $inp . 'ms' ),
					array(
						'subject' => wp_make_link_relative( $url ),
						'metrics' => compact( 'lcp', 'cls', 'inp' ),
					)
				);
			}
		}
		if ( ! $ok ) {
			return $this->skip( 'PageSpeed Insights returned no data' );
		}
		return $this->result( $out, "$ok URLs within the good thresholds." );
	}
}
