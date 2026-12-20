<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Https extends AbstractCheck {
	const ID     = 'env.https';
	const TITLE  = 'HTTPS';
	const WEIGHT = 9;
	const WHY    = 'Without HTTPS, logins and form data travel in plain text and browsers warn visitors.';
	const ADVICE = 'Install an SSL certificate, set both site URLs to https and redirect http to https.';
	public function run( Context $ctx ): CheckResult {
		$home = (string) get_option( 'home' );
		if ( 'local' === $ctx->environment ) {
			return $this->skip( 'local environment' );
		}
		if ( 0 !== strpos( $home, 'https://' ) ) {
			return $this->issue( 'critical', 'Site address is ' . $home );
		}
		$res = $ctx->fetcher->get( set_url_scheme( home_url( '/' ), 'http' ), 0 );
		if ( 200 === $res['code'] ) {
			return $this->issue( 'warning', 'The http address answers without redirecting to https.' );
		}
		return $this->pass( 'Served over HTTPS.' );
	}
}
