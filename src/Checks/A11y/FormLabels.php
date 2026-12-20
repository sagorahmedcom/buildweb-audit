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

class FormLabels extends PageCheck {
	const ID     = 'a11y.form_labels';
	const TITLE  = 'Unlabelled form fields';
	const WEIGHT = 7;
	const WHY    = 'Without a label, a screen reader user cannot tell what to type.';
	const ADVICE = 'Add a label or aria-label to each field.';
	protected function inspect( Page $page, Context $ctx ) {
		$bad = 0;
		foreach ( $page->all( '//input[not(@type="hidden") and not(@type="submit") and not(@type="button") and not(@type="image") and not(@type="reset")]|//textarea|//select' ) as $el ) {
			$id       = $el->getAttribute( 'id' );
			$labelled = $el->getAttribute( 'aria-label' ) || $el->getAttribute( 'aria-labelledby' ) || $el->getAttribute( 'title' )
				|| $page->xpath->query( 'ancestor::label', $el )->length
				|| ( $id && false === strpos( $id, '"' ) && $page->count( '//label[@for="' . $id . '"]' ) );
			$bad     += $labelled ? 0 : 1;
		}
		return $bad ? "$bad fields" : null;
	}
}
