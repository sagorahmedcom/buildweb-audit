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

class Headings extends PageCheck {
	const ID     = 'seo.headings';
	const TITLE  = 'H1 headings';
	const WEIGHT = 4;
	const STATUS = 'notice';
	const WHY    = 'One clear H1 tells readers and search engines what the page is about.';
	const ADVICE = 'Give each listed page exactly one H1.';
	protected function inspect( Page $page, Context $ctx ) {
		$n = $page->count( '//h1' );
		return 1 === $n ? null : "$n h1 elements";
	}
}
