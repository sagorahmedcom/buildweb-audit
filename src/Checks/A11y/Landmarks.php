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

class Landmarks extends PageCheck {
	const ID     = 'a11y.landmarks';
	const TITLE  = 'Page landmarks';
	const WEIGHT = 3;
	const STATUS = 'notice';
	const WHY    = 'Landmarks let assistive technology jump to the main content.';
	const ADVICE = 'Wrap the content in a main element.';
	protected function inspect( Page $page, Context $ctx ) {
		return $page->count( '//main|//*[@role="main"]' ) ? null : 'no main landmark';
	}
}
