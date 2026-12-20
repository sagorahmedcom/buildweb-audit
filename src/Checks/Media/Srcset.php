<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Srcset extends PageCheck {
	const ID     = 'media.srcset';
	const TITLE  = 'Responsive images';
	const WEIGHT = 3;
	const STATUS = 'notice';
	const WHY    = 'Without srcset, phones download desktop-size images.';
	const ADVICE = 'Output images with wp_get_attachment_image or add srcset.';
	protected function inspect( Page $page, Context $ctx ) {
		$n = $page->count( '//img[contains(@src,"/uploads/") and not(@srcset)]' );
		return $n > 2 ? "$n uploaded images without srcset" : null;
	}
}
