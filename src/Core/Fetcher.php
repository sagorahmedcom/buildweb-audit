<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Loopback fetches of the site's own front end, cached for one run.
 */
final class Fetcher {
	/** @var array url => response */
	private $cache;

	public function __construct( array $cache = array() ) {
		$this->cache = $cache;
	}

	public function cache() {
		return $this->cache;
	}

	/** @return array code, headers, body, error. */
	public function get( $url, $redirects = 3, $keep = true ) {
		$key = $redirects . ' ' . $url;
		if ( isset( $this->cache[ $key ] ) ) {
			return $this->cache[ $key ];
		}
		$res = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => $redirects,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions
				'user-agent'  => 'BuildWebAudit/' . BWA_VERSION,
			)
		);
		if ( is_wp_error( $res ) ) {
			$out = array(
				'code'    => 0,
				'headers' => array(),
				'body'    => '',
				'error'   => $res->get_error_message(),
			);
		} else {
			$headers = wp_remote_retrieve_headers( $res );
			$out     = array(
				'code'    => (int) wp_remote_retrieve_response_code( $res ),
				'headers' => array_change_key_case( is_object( $headers ) ? $headers->getAll() : (array) $headers ),
				'body'    => substr( (string) wp_remote_retrieve_body( $res ), 0, 400000 ),
				'error'   => '',
			);
			// A bot challenge is not the page.
			if ( 200 === $out['code'] && preg_match( '/cf-browser-verification|challenge-platform|Just a moment\.\.\./', substr( $out['body'], 0, 5000 ) ) ) {
				$out['code']  = 0;
				$out['error'] = 'challenge page';
			}
		}
		if ( $keep ) {
			$this->cache[ $key ] = $out;
		}
		return $out;
	}

	public static function reason( array $res ) {
		return $res['error'] ? 'could not fetch: ' . $res['error'] : 'could not fetch: HTTP ' . $res['code'];
	}
}
