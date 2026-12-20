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

class StructuredData extends PageCheck {
	const ID     = 'seo.structured_data';
	const TITLE  = 'Structured data';
	const WEIGHT = 3;
	const STATUS = 'notice';
	const WHY    = 'Structured data enables richer search results.';
	const ADVICE = 'Enable schema output in the SEO plugin for these templates.';
	protected function inspect( Page $page, Context $ctx ) {
		return $page->count( '//script[@type="application/ld+json"]|//*[@itemscope]' ) ? null : 'none';
	}
}
