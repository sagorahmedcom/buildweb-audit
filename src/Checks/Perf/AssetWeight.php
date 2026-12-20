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

class AssetWeight extends PageCheck {
	const ID     = 'perf.asset_weight';
	const TITLE  = 'CSS and JavaScript weight';
	const WEIGHT = 6;
	const WHY    = 'Many large files make pages slow, especially on phones.';
	const ADVICE = 'Remove unused plugin assets and combine or minify with the caching plugin.';
	protected function inspect( Page $page, Context $ctx ) {
		$count = 0;
		$bytes = 0;
		foreach ( $page->all( '//script[@src]/@src|//link[@rel="stylesheet"]/@href' ) as $a ) {
			++$count;
			// Local files are measured on disk; remote ones only counted.
			$url  = strtok( $a->value, '?' );
			$base = site_url( '/' );
			if ( 0 === strpos( $url, $base ) ) {
				$file   = ABSPATH . substr( $url, strlen( $base ) );
				$bytes += ( 0 === validate_file( substr( $url, strlen( $base ) ) ) && is_file( $file ) ) ? filesize( $file ) : 0;
			}
		}
		$heavy = $count > Env::threshold( 'asset_count', 40 ) || $bytes > Env::threshold( 'asset_bytes', MB_IN_BYTES );
		return $heavy ? "$count files, " . size_format( $bytes ) : null;
	}
}
