<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MetaTitles extends PageCheck {
	const ID     = 'seo.meta_titles';
	const TITLE  = 'Page titles';
	const WEIGHT = 7;
	const WHY    = 'The title is the headline shown in search results.';
	const ADVICE = 'Write a unique title of about 30 to 60 characters for each listed page.';
	protected function inspect( Page $page, Context $ctx ) {
		$node = $page->all( '//head/title' );
		$len  = $node ? mb_strlen( trim( $node[0]->textContent ) ) : 0;
		if ( ! $len ) {
			return 'no title';
		}
		return $len > Env::threshold( 'title_length', 65 ) ? "title is $len characters" : null;
	}
}
