<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class BrokenLinks extends AbstractCheck {
	const ID       = 'seo.broken_links';
	const TITLE    = 'Broken internal links';
	const WEIGHT   = 6;
	const COST     = 'heavy';
	const REQUIRES = array( 'page' );
	const WHY      = 'Broken links frustrate visitors and waste crawl budget.';
	const ADVICE   = 'Fix or remove each listed link, or add a redirect.';
	public function run( Context $ctx ): CheckResult {
		$links = array();
		$home  = home_url( '/' );
		foreach ( $ctx->pages() as $url => $res ) {
			$page = new \BuildWeb\Audit\Core\Page( $url, $res );
			foreach ( $page->all( '//a[@href]/@href' ) as $a ) {
				$href = strtok( $a->value, '#' );
				if ( $href && 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ) {
					$href = untrailingslashit( home_url() ) . $href;
				}
				if ( $href && 0 === strpos( $href, $home ) && false === strpos( $href, 'wp-admin' ) && false === strpos( $href, 'wp-login' ) && false === strpos( $href, 'action=' ) ) {
					$links[ $href ] = $url;
				}
			}
		}
		$links = array_slice( $links, 0, (int) \BuildWeb\Audit\Data\Settings::get( 'crawl_limit' ), true );
		$bad   = array();
		foreach ( $links as $href => $from ) {
			$code = $ctx->fetcher->get( $href, 3, false )['code'];
			if ( 404 === $code || 410 === $code ) {
				$bad[] = wp_make_link_relative( $href ) . ' (on ' . wp_make_link_relative( $from ) . ')';
			}
		}
		$note = 'Checked ' . count( $links ) . ' links from sampled pages, not a full crawl.';
		return $bad ? $this->issue( 'warning', self::sample( $bad ) . '. ' . $note, array( 'metrics' => array( 'links' => $bad ) ) ) : $this->pass( "No broken links. $note" );
	}
}
