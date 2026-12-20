<?php
namespace BuildWeb\Audit\Checks\A11y;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Lang extends PageCheck {
	const ID     = 'a11y.lang';
	const TITLE  = 'Page language';
	const WEIGHT = 7;
	const WHY    = 'Screen readers need the language to pronounce text.';
	const ADVICE = 'Call language_attributes() on the html element.';
	protected function inspect( Page $page, Context $ctx ) {
		return $page->count( '//html[@lang and string-length(@lang)>0]' ) ? null : 'no lang attribute';
	}
}
