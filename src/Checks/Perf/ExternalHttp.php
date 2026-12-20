<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ExternalHttp extends AbstractCheck {
	const ID       = 'perf.external_http';
	const TITLE    = 'Server-side external HTTP calls';
	const WEIGHT   = 4;
	const REQUIRES = array( 'query_monitor' );
	const WHY      = 'PHP waits for every external call it makes before it can finish the page.';
	const ADVICE   = 'Disable or defer the features calling the listed hosts.';
	public function run( Context $ctx ): CheckResult {
		$collector = \QM_Collectors::get( 'http' );
		if ( $collector && method_exists( $collector, 'process' ) ) {
			$collector->process();
		}
		$data  = $collector ? $collector->get_data() : null;
		$calls = is_object( $data ) ? ( $data->http ?? null ) : ( $data['http'] ?? null );
		if ( ! is_array( $calls ) ) {
			return $this->skip( 'Query Monitor collected no HTTP data for this request' );
		}
		$own   = wp_parse_url( home_url(), PHP_URL_HOST );
		$hosts = array();
		foreach ( $calls as $c ) {
			$host = wp_parse_url( $c['url'] ?? '', PHP_URL_HOST );
			if ( $host && $host !== $own && 'api.wordpress.org' !== $host ) {
				$hosts[ $host ] = true;
			}
		}
		return $hosts ? $this->issue( 'notice', 'Seen on the audit request: ' . self::sample( array_keys( $hosts ) ) ) : $this->pass( 'No third-party calls on the audit request.' );
	}
}
