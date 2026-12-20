<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Canonical extends PageCheck {
	const ID     = 'seo.canonical';
	const TITLE  = 'Canonical tags';
	const WEIGHT = 5;
	const WHY    = 'Conflicting or foreign canonicals tell search engines to rank a different page.';
	const ADVICE = 'Leave exactly one canonical pointing at this site.';
	protected function inspect( Page $page, Context $ctx ) {
		$links = $page->all( '//link[@rel="canonical"]/@href' );
		if ( count( $links ) > 1 ) {
			return count( $links ) . ' canonical tags';
		}
		$host = $links ? wp_parse_url( $links[0]->value, PHP_URL_HOST ) : null;
		return ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) ? "points to $host" : null;
	}
}
