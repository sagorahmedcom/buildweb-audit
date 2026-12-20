<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class RenderBlocking extends PageCheck {
	const ID     = 'perf.render_blocking';
	const TITLE  = 'Render-blocking scripts';
	const WEIGHT = 5;
	const WHY    = 'Scripts in the head without defer or async delay the first paint.';
	const ADVICE = 'Defer the scripts listed, using the caching plugin or wp_script_add_data strategy.';
	protected function inspect( Page $page, Context $ctx ) {
		$n = $page->count( '//head//script[@src and not(@defer) and not(@async) and not(@type="module")]' );
		return $n > Env::threshold( 'render_blocking', 3 ) ? "$n blocking scripts" : null;
	}
}
