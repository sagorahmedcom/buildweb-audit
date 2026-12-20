<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Compression extends PageCheck {
	const ID     = 'env.compression';
	const TITLE  = 'Compression';
	const WEIGHT = 4;
	const WHY    = 'Compressed HTML is several times smaller to download.';
	const ADVICE = 'Enable gzip or Brotli at the web server or CDN.';
	public function run( Context $ctx ): CheckResult {
		// WordPress' HTTP client decompresses and keeps the header when the server compressed.
		$res = wp_remote_get(
			home_url( '/' ),
			array(
				'timeout'    => 8,
				'decompress' => false,
				'sslverify'  => false,
				'headers'    => array( 'Accept-Encoding' => 'gzip, br' ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
			return $this->skip( 'could not fetch the home page' );
		}
		$enc = wp_remote_retrieve_header( $res, 'content-encoding' );
		return $enc ? $this->pass( 'Encoding: ' . $enc ) : $this->issue( 'warning', 'The home page is sent uncompressed.' );
	}
	protected function inspect( Page $page, Context $ctx ) {
		return null;
	}
}
