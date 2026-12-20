<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

/** Applies the toggles switched on by approved fixes. */
final class Hardening {
	const OPTION = 'bwa_hardening';

	const HEADERS = array(
		'header_hsts'     => 'Strict-Transport-Security: max-age=31536000',
		'header_nosniff'  => 'X-Content-Type-Options: nosniff',
		'header_referrer' => 'Referrer-Policy: strict-origin-when-cross-origin',
	);

	const TOGGLES = array( 'header_hsts', 'header_nosniff', 'header_referrer', 'xmlrpc_off', 'author_enum_off', 'rest_users_off', 'hide_version', 'limit_revisions' );

	public static function enabled() {
		return array_values( array_intersect( self::TOGGLES, (array) get_option( self::OPTION, array() ) ) );
	}

	public static function boot() {
		$on = self::enabled();
		if ( ! $on ) {
			return;
		}
		add_action(
			'send_headers',
			static function () use ( $on ) {
				foreach ( self::HEADERS as $key => $header ) {
					if ( in_array( $key, $on, true ) && ( 'header_hsts' !== $key || is_ssl() ) && ! headers_sent() ) {
						header( $header );
					}
				}
			}
		);
		if ( in_array( 'xmlrpc_off', $on, true ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array' );
		}
		if ( in_array( 'author_enum_off', $on, true ) ) {
			add_action(
				'template_redirect',
				static function () {
					if ( isset( $_GET['author'] ) && ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
						wp_safe_redirect( home_url( '/' ), 301 );
						exit;
					}
				},
				1
			);
		}
		if ( in_array( 'rest_users_off', $on, true ) ) {
			add_filter(
				'rest_endpoints',
				static function ( $endpoints ) {
					if ( ! is_user_logged_in() ) {
						unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
					}
					return $endpoints;
				}
			);
		}
		if ( in_array( 'hide_version', $on, true ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}
		if ( in_array( 'limit_revisions', $on, true ) ) {
			add_filter(
				'wp_revisions_to_keep',
				static function ( $num ) {
					return ( $num < 0 || $num > 10 ) ? 10 : $num;
				}
			);
		}
	}
}
