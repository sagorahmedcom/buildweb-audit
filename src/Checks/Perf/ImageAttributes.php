<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ImageAttributes extends PageCheck {
	const ID     = 'perf.image_attributes';
	const TITLE  = 'Above-the-fold images';
	const WEIGHT = 4;
	const WHY    = 'Images without width and height shift the layout; the main image should load first.';
	const ADVICE = 'Add width and height to the first images and fetchpriority="high" to the largest one.';
	protected function inspect( Page $page, Context $ctx ) {
		$imgs = array_slice( $page->all( '//img' ), 0, 3 );
		$bad  = 0;
		foreach ( $imgs as $img ) {
			$bad += ( $img->getAttribute( 'width' ) && $img->getAttribute( 'height' ) ) ? 0 : 1;
		}
		if ( $bad ) {
			return "$bad early images without dimensions";
		}
		return ( $imgs && ! $page->count( '//img[@fetchpriority="high"]' ) ) ? 'no image has fetchpriority="high"' : null;
	}
}
