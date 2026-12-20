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

class LazyLoading extends PageCheck {
	const ID     = 'media.lazy_loading';
	const TITLE  = 'Lazy loading';
	const WEIGHT = 4;
	const WHY    = 'Without lazy loading, off-screen images download immediately.';
	const ADVICE = 'Remove whatever disables native lazy loading.';
	protected function inspect( Page $page, Context $ctx ) {
		$n = $page->count( '//img' );
		return ( $n > 5 && ! $page->count( '//img[@loading="lazy"]' ) ) ? "$n images, none lazy" : null;
	}
}
