<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// wp_remote_get() cannot report the protocol version, so this probe uses cURL.
// phpcs:disable WordPress.WP.AlternativeFunctions
// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class HttpProtocol extends AbstractCheck {
	const ID       = 'env.http_protocol';
	const TITLE    = 'HTTP/2 or HTTP/3';
	const WEIGHT   = 2;
	const REQUIRES = array( 'page' );
	const WHY      = 'HTTP/2 and HTTP/3 load many files over one connection.';
	const ADVICE   = 'Enable HTTP/2 or HTTP/3 at the host or CDN.';
	public function run( Context $ctx ): CheckResult {
		if ( ! function_exists( 'curl_init' ) || ! defined( 'CURL_HTTP_VERSION_2_0' ) || 0 !== strpos( home_url(), 'https://' ) ) {
			return $this->skip( 'needs HTTPS and cURL with HTTP/2' );
		}
		$h = curl_init( home_url( '/' ) ); // phpcs:disable WordPress.WP.AlternativeFunctions // phpcs:ignore WordPress.WP.AlternativeFunctions
		curl_setopt_array(
			$h,
			array(
				CURLOPT_NOBODY         => true,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT        => 8,
				CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2_0,
				CURLOPT_SSL_VERIFYPEER => false,
			)
		);
		curl_exec( $h );
		$v = (int) curl_getinfo( $h, CURLINFO_HTTP_VERSION );
		if ( ! $v ) {
			return $this->skip( 'protocol could not be read' );
		}
		return $v >= CURL_HTTP_VERSION_2_0 ? $this->pass( 'HTTP/2 or newer.' ) : $this->issue( 'notice', 'Served over HTTP/1.x.' );
	}
}
