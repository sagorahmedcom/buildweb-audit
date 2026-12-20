<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

final class Settings {
	const DEFAULTS = array(
		'retention'       => 20,
		'url_limit'       => 10,
		'crawl_limit'     => 50,
		'disabled_checks' => array(),
		'pagespeed_key'   => '',
		'wpscan_key'      => '',
		'dns_lookups'     => false,
		'keep_data'       => false,
		'schedule'        => '',
	);

	public static function all() {
		return array_merge( self::DEFAULTS, (array) get_option( 'bwa_settings', array() ) );
	}

	public static function get( $key ) {
		return self::all()[ $key ] ?? null;
	}

	public static function sanitize( array $in ) {
		return array(
			'retention'       => min( 200, max( 1, (int) ( $in['retention'] ?? 20 ) ) ),
			'url_limit'       => min( 50, max( 1, (int) ( $in['url_limit'] ?? 10 ) ) ),
			'crawl_limit'     => min( 500, max( 1, (int) ( $in['crawl_limit'] ?? 50 ) ) ),
			'disabled_checks' => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $in['disabled_checks'] ?? array() ) ) ) ),
			'pagespeed_key'   => sanitize_text_field( $in['pagespeed_key'] ?? '' ),
			'wpscan_key'      => sanitize_text_field( $in['wpscan_key'] ?? '' ),
			'dns_lookups'     => ! empty( $in['dns_lookups'] ),
			'keep_data'       => ! empty( $in['keep_data'] ),
			'schedule'        => in_array( $in['schedule'] ?? '', array( 'daily', 'weekly' ), true ) ? $in['schedule'] : '',
		);
	}

	public static function sync_schedule() {
		$want = self::get( 'schedule' );
		if ( wp_get_schedule( 'bwa_scheduled_audit' ) === ( $want ? $want : false ) ) {
			return;
		}
		wp_clear_scheduled_hook( 'bwa_scheduled_audit' );
		if ( $want ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, $want, 'bwa_scheduled_audit' );
		}
	}
}
