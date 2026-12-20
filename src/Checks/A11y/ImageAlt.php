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

class ImageAlt extends PageCheck {
	const ID     = 'a11y.image_alt';
	const TITLE  = 'Images without alt attribute';
	const WEIGHT = 8;
	const WHY    = 'Screen readers read the file name when alt is missing. See also media.missing_alt.';
	const ADVICE = 'Add alt text, or alt="" for decoration.';
	protected function inspect( Page $page, Context $ctx ) {
		$n = $page->count( '//img[not(@alt)]' );
		return $n ? "$n images" : null;
	}
}
