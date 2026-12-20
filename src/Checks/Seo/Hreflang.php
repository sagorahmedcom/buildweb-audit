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

class Hreflang extends PageCheck {
	const ID     = 'seo.hreflang';
	const TITLE  = 'hreflang consistency';
	const WEIGHT = 2;
	const WHY    = 'Broken hreflang sets make search engines show the wrong language.';
	const ADVICE = 'Each language version must list itself and every other version.';
	protected function inspect( Page $page, Context $ctx ) {
		$links = $page->all( '//link[@rel="alternate" and @hreflang]' );
		if ( ! $links ) {
			return null;
		}
		$langs = array();
		$self  = false;
		foreach ( $links as $l ) {
			$langs[] = $l->getAttribute( 'hreflang' );
			$self    = $self || untrailingslashit( $l->getAttribute( 'href' ) ) === untrailingslashit( $page->url );
		}
		if ( count( $langs ) !== count( array_unique( $langs ) ) ) {
			return 'duplicate language codes';
		}
		return $self ? null : 'no self-referencing entry';
	}
}
