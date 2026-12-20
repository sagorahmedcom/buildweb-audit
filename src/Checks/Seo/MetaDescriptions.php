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

class MetaDescriptions extends PageCheck {
	const ID     = 'seo.meta_descriptions';
	const TITLE  = 'Meta descriptions';
	const WEIGHT = 6;
	const WHY    = 'The description is the summary searchers read before clicking.';
	const ADVICE = 'Write a description of about 70 to 160 characters for each listed page.';
	protected function inspect( Page $page, Context $ctx ) {
		$node = $page->all( '//meta[@name="description"]/@content' );
		if ( ! $node ) {
			return 'missing';
		}
		$len = mb_strlen( trim( $node[0]->value ) );
		if ( $len < Env::threshold( 'description_min', 50 ) ) {
			return "only $len characters";
		}
		return $len > Env::threshold( 'description_max', 165 ) ? "$len characters" : null;
	}
}
