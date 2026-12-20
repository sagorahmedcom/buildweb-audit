<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Sitemap extends AbstractCheck {
	const ID       = 'seo.sitemap';
	const TITLE    = 'XML sitemap';
	const WEIGHT   = 5;
	const REQUIRES = array( 'page' );
	const WHY      = 'A sitemap helps search engines find every page.';
	const ADVICE   = 'Enable the sitemap in the SEO plugin or core and check it lists URLs.';
	public function run( Context $ctx ): CheckResult {
		// Core knows where its own sitemap is, whatever the permalink setting.
		$urls  = array_filter(
			array(
				function_exists( 'get_sitemap_url' ) ? get_sitemap_url( 'index' ) : '',
				home_url( '/wp-sitemap.xml' ),
				home_url( '/sitemap_index.xml' ),
				home_url( '/sitemap.xml' ),
			)
		);
		$codes = array();
		$empty = false;
		foreach ( array_unique( $urls ) as $url ) {
			$res = $ctx->fetcher->get( $url );
			// A themed 200 page is not a sitemap.
			$is_xml = 200 === $res['code'] && 0 === strpos( ltrim( $res['body'] ), '<?xml' );
			if ( $is_xml && false !== strpos( $res['body'], '<loc>' ) ) {
				return $this->pass( wp_make_link_relative( $url ) . ' lists URLs.' );
			}
			$empty   = $empty || $is_xml;
			$codes[] = 200 === $res['code'] ? 404 : $res['code'];
		}
		if ( $empty ) {
			return $this->issue( 'warning', 'A sitemap answers but lists no URLs.' );
		}
		if ( array( 404 ) === array_values( array_unique( $codes ) ) ) {
			return $this->issue( 'warning', 'No sitemap at the usual addresses.' );
		}
		return $this->skip( 'sitemap could not be fetched: HTTP ' . implode( '/', $codes ) );
	}
}
