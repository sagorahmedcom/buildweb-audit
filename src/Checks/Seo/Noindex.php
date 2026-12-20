<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Noindex extends PageCheck {
	const ID     = 'seo.noindex_pages';
	const TITLE  = 'noindex on sampled pages';
	const WEIGHT = 8;
	const WHY    = 'A noindex tag removes that page from search results.';
	const ADVICE = 'Remove noindex from pages that should rank.';
	protected function inspect( Page $page, Context $ctx ) {
		if ( Env::is_non_production( $ctx ) || '0' === (string) get_option( 'blog_public' ) ) {
			return null;
		}
		$tag = $page->count( '//meta[@name="robots" and contains(@content,"noindex")]' );
		return ( $tag || false !== stripos( $page->header( 'x-robots-tag' ), 'noindex' ) ) ? 'marked noindex' : null;
	}
}
