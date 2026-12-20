<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class SslExpiry extends AbstractCheck {
	const ID     = 'security.ssl_expiry';
	const TITLE  = 'SSL certificate expiry';
	const WEIGHT = 9;
	const WHY    = 'An expired certificate blocks visitors with a warning.';
	const ADVICE = 'Renew the certificate and check auto-renewal.';
	public function run( Context $ctx ): CheckResult {
		if ( 0 !== strpos( home_url(), 'https://' ) || ! function_exists( 'openssl_x509_parse' ) ) {
			return $this->skip( 'no HTTPS or no OpenSSL' );
		}
		$host   = wp_parse_url( home_url(), PHP_URL_HOST );
		$stream = stream_context_create(
			array(
				'ssl' => array(
					'capture_peer_cert' => true,
					'verify_peer'       => false,
					'verify_peer_name'  => false,
				),
			)
		);
		$client = @stream_socket_client( "ssl://$host:443", $errno, $error, 8, STREAM_CLIENT_CONNECT, $stream ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( ! $client ) {
			return $this->skip( 'could not connect to read the certificate' );
		}
		$cert = openssl_x509_parse( stream_context_get_params( $client )['options']['ssl']['peer_certificate'] );
		fclose( $client ); // phpcs:ignore
		$days = (int) floor( ( $cert['validTo_time_t'] - time() ) / DAY_IN_SECONDS );
		if ( $days < 0 ) {
			return $this->issue( 'critical', 'The certificate has expired.' );
		}
		return $days < 14 ? $this->issue( 'warning', "Expires in $days days." ) : $this->pass( "Valid for $days more days." );
	}
}
