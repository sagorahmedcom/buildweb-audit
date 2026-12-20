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

class HeadingOrder extends PageCheck {
	const ID     = 'a11y.heading_order';
	const TITLE  = 'Skipped heading levels';
	const WEIGHT = 3;
	const STATUS = 'notice';
	const WHY    = 'Screen reader users navigate by heading level.';
	const ADVICE = 'Do not jump levels, for example from H2 to H4.';
	protected function inspect( Page $page, Context $ctx ) {
		$last = 0;
		foreach ( $page->all( '//h1|//h2|//h3|//h4|//h5|//h6' ) as $h ) {
			$level = (int) substr( $h->nodeName, 1 ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			if ( $last && $level > $last + 1 ) {
				return "h$last followed by h$level";
			}
			$last = $level;
		}
		return null;
	}
}
