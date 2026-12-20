<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Headers extends AbstractCheck {
	const ID       = 'security.headers';
	const TITLE    = 'Security headers';
	const WEIGHT   = 5;
	const REQUIRES = array( 'page' );
	const WHY      = 'These headers make browsers refuse common attacks.';
	public function run( Context $ctx ): CheckResult {
		$pages   = $ctx->pages();
		$headers = reset( $pages )['headers'];
		$want    = array(
			'x-content-type-options' => 'header_nosniff',
			'referrer-policy'        => 'header_referrer',
		);
		if ( is_ssl() || 0 === strpos( home_url(), 'https://' ) ) {
			$want['strict-transport-security'] = 'header_hsts';
		}
		$out = array();
		foreach ( $want as $name => $toggle ) {
			if ( empty( $headers[ $name ] ) ) {
				$out[] = $this->finding(
					'notice',
					"$name is missing.",
					array(
						'subject' => $name,
						'fix'     => FixPlan::bounded( 'enable_hardening', array( 'toggle' => $toggle ), 'header_hsts' === $toggle ? 'needs_review' : 'safe' ),
					)
				);
			}
		}
		if ( empty( $headers['content-security-policy'] ) ) {
			$out[] = $this->finding(
				'notice',
				'content-security-policy is missing.',
				array(
					'subject' => 'content-security-policy',
					'fix'     => FixPlan::brief( 'Draft a Content-Security-Policy in report-only mode first; a wrong policy breaks the site.' ),
				)
			);
		}
		return $this->result( $out, 'Headers present.' );
	}
}
