<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MultiplePlugins extends AbstractCheck {
	const ID      = 'seo.multiple_plugins';
	const TITLE   = 'Multiple SEO plugins';
	const WEIGHT  = 9;
	const WHY     = 'Two SEO plugins print conflicting titles, canonicals and sitemaps.';
	const PLUGINS = array( 'wordpress-seo', 'seo-by-rank-math', 'all-in-one-seo-pack', 'wp-seopress', 'autodescription', 'squirrly-seo' );
	public function run( Context $ctx ): CheckResult {
		$found = array();
		foreach ( $ctx->active_plugins as $file ) {
			if ( in_array( Context::slug( $file ), self::PLUGINS, true ) ) {
				$found[ Context::slug( $file ) ] = $file;
			}
		}
		if ( count( $found ) > 1 ) {
			return $this->issue(
				'critical',
				implode( ', ', array_keys( $found ) ),
				array(
					'subject' => 'seo',
					'fix'     => FixPlan::bounded( 'deactivate_plugin', array( 'plugin' => end( $found ) ), 'needs_review' ),
				)
			);
		}
		return $this->pass( $found ? key( $found ) : 'No dedicated SEO plugin.' );
	}
}
