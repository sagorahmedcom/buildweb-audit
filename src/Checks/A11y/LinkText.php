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

class LinkText extends PageCheck {
	const ID     = 'a11y.link_text';
	const TITLE  = 'Vague link text';
	const WEIGHT = 3;
	const STATUS = 'notice';
	const WHY    = '"Click here" says nothing when links are read out of context.';
	const ADVICE = 'Say where the link goes, or add an aria-label.';
	protected function inspect( Page $page, Context $ctx ) {
		$n = 0;
		foreach ( $page->all( '//a[@href and not(@aria-label)]' ) as $a ) {
			$n += in_array( strtolower( trim( $a->textContent, " \t\n\r.»→…" ) ), array( 'click here', 'read more', 'here', 'more' ), true ) ? 1 : 0; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		}
		return $n ? "$n links" : null;
	}
}
