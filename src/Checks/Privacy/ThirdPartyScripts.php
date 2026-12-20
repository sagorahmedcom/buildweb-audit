<?php
namespace BuildWeb\Audit\Checks\Privacy;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ThirdPartyScripts extends AbstractCheck {
	const ID       = 'privacy.third_party_hosts';
	const TITLE    = 'Third-party hosts';
	const WEIGHT   = 2;
	const REQUIRES = array( 'page' );
	const WHY      = 'Every external host receives visitor data and can slow the page.';
	const ADVICE   = 'Self-host what you can and remove what you do not need.';
	public function run( Context $ctx ): CheckResult {
		$hosts = array();
		foreach ( $ctx->pages() as $url => $res ) {
			$hosts = array_merge( $hosts, ( new \BuildWeb\Audit\Core\Page( $url, $res ) )->external_hosts() );
		}
		$hosts = array_values( array_unique( $hosts ) );
		$text  = $hosts ? count( $hosts ) . ' hosts: ' . implode( ', ', $hosts ) : 'No external hosts.';
		return count( $hosts ) > Env::threshold( 'third_party_hosts', 8 ) ? $this->issue( 'notice', $text, array( 'metrics' => compact( 'hosts' ) ) ) : $this->pass( $text, compact( 'hosts' ) );
	}
}
