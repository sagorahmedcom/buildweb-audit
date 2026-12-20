<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DnsRecords extends AbstractCheck {
	const ID       = 'forms.dns_records';
	const TITLE    = 'SPF and DMARC';
	const WEIGHT   = 6;
	const REQUIRES = array( 'ext' );
	const WHY      = 'Without SPF and DMARC, mail from this domain is easier to reject.';
	const ADVICE   = 'Publish SPF and DMARC TXT records for the sending domain.';
	public function run( Context $ctx ): CheckResult {
		if ( ! \BuildWeb\Audit\Data\Settings::get( 'dns_lookups' ) ) {
			return $this->skip( 'DNS lookups are not enabled' );
		}
		if ( ! function_exists( 'dns_get_record' ) ) {
			return $this->skip( 'DNS functions are disabled' );
		}
		$host  = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$has   = static function ( $name, $needle ) {
			$records = @dns_get_record( $name, DNS_TXT ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( false === $records ) {
				return null;
			}
			foreach ( $records as $r ) {
				if ( false !== stripos( $r['txt'] ?? '', $needle ) ) {
					return true;
				}
			}
			return false;
		};
		$spf   = $has( $host, 'v=spf1' );
		$dmarc = $has( "_dmarc.$host", 'v=DMARC1' );
		if ( null === $spf || null === $dmarc ) {
			return $this->skip( 'DNS lookup failed' );
		}
		$missing = array_keys(
			array_filter(
				array(
					'SPF'   => ! $spf,
					'DMARC' => ! $dmarc,
				)
			)
		);
		return $missing ? $this->issue( 'warning', implode( ' and ', $missing ) . " missing for $host" ) : $this->pass( "SPF and DMARC present for $host" );
	}
}
