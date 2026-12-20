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

class SkipLink extends PageCheck {
	const ID     = 'a11y.skip_link';
	const TITLE  = 'Skip to content link';
	const WEIGHT = 4;
	const STATUS = 'notice';
	const WHY    = 'Keyboard users need a way past the menu.';
	const ADVICE = 'Add a skip link as the first focusable element.';
	protected function inspect( Page $page, Context $ctx ) {
		// Block themes add theirs with script, so look for the wrapper too.
		return ( $page->count( '//a[starts-with(@href,"#") and contains(translate(.,"SKIP","skip"),"skip")]' ) || false !== strpos( $page->body, 'skip-link' ) ) ? null : 'none';
	}
}
