<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PageCache extends AbstractCheck {
	const ID      = 'perf.page_cache';
	const TITLE   = 'Page caching';
	const WEIGHT  = 7;
	const WHY     = 'Page caching is the biggest single server speed gain; two caching plugins fight each other.';
	const ADVICE  = 'Install one page cache plugin, or enable the host cache.';
	const PLUGINS = array( 'litespeed-cache', 'wp-rocket', 'w3-total-cache', 'wp-super-cache', 'wp-fastest-cache', 'cache-enabler', 'sg-cachepress', 'breeze', 'hummingbird-performance' );
	public function run( Context $ctx ): CheckResult {
		$found = array();
		foreach ( $ctx->active_plugins as $file ) {
			if ( in_array( Context::slug( $file ), self::PLUGINS, true ) ) {
				$found[ Context::slug( $file ) ] = $file;
			}
		}
		if ( count( $found ) > 1 ) {
			$drop = end( $found );
			return $this->issue(
				'critical',
				'Conflicting cache plugins: ' . implode( ', ', array_keys( $found ) ),
				array(
					'subject' => 'caching',
					'fix'     => FixPlan::bounded( 'deactivate_plugin', array( 'plugin' => $drop ), 'needs_review' ),
				)
			);
		}
		if ( $found || ( defined( 'WP_CACHE' ) && WP_CACHE ) ) {
			return $this->pass( $found ? key( $found ) : 'WP_CACHE is on.' );
		}
		return $this->issue( 'warning', 'No page cache detected (a server or CDN cache may not be visible from PHP).' );
	}
}
