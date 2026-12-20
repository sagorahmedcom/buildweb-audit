<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Indexability extends AbstractCheck {
	const ID     = 'seo.indexability';
	const TITLE  = 'Search engine visibility';
	const WEIGHT = 10;
	const WHY    = 'A hidden live site loses all search traffic; an indexed test site competes with the real one.';
	public function run( Context $ctx ): CheckResult {
		if ( 'local' === $ctx->environment ) {
			return $this->skip( 'local environment' );
		}
		$public = '0' !== (string) get_option( 'blog_public' );
		$test   = Env::is_non_production( $ctx );
		if ( ! $test && ! $public ) {
			return $this->issue(
				'critical',
				'This production site asks search engines not to index it.',
				array(
					'fix' => FixPlan::bounded(
						'set_option',
						array(
							'name'  => 'blog_public',
							'value' => '1',
						),
						'needs_review'
					),
				)
			);
		}
		if ( $test && $public ) {
			return $this->issue(
				'critical',
				'This test or staging site can be indexed.',
				array(
					'fix' => FixPlan::bounded(
						'set_option',
						array(
							'name'  => 'blog_public',
							'value' => '0',
						)
					),
				)
			);
		}
		return $this->pass( 'Visibility matches the environment.' );
	}
}
