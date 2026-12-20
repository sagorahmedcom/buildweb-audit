<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Vulnerabilities extends AbstractCheck {
	const ID       = 'plugins.vulnerabilities';
	const TITLE    = 'Known vulnerabilities';
	const WEIGHT   = 10;
	const COST     = 'heavy';
	const REQUIRES = array( 'ext' );
	const WHY      = 'Known vulnerabilities are what attackers scan for.';
	const ADVICE   = 'Update the plugin, or remove it if no fixed version exists.';
	public function run( Context $ctx ): CheckResult {
		$key = \BuildWeb\Audit\Data\Settings::get( 'wpscan_key' );
		if ( ! $key ) {
			return $this->skip( 'no API key configured' );
		}
		$out    = array();
		$looked = 0;
		foreach ( $ctx->active_plugins as $file ) {
			$slug = Context::slug( $file );
			$res  = wp_remote_get(
				'https://wpscan.com/api/v3/plugins/' . rawurlencode( $slug ),
				array(
					'timeout' => 15,
					'headers' => array( 'Authorization' => 'Token token=' . $key ),
				)
			);
			$json = is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
			if ( ! isset( $json[ $slug ] ) ) {
				continue;
			}
			++$looked;
			$version = $ctx->plugins[ $file ]['Version'] ?? '0';
			$open    = array();
			foreach ( (array) ( $json[ $slug ]['vulnerabilities'] ?? array() ) as $v ) {
				if ( empty( $v['fixed_in'] ) || version_compare( $version, $v['fixed_in'], '<' ) ) {
					$open[] = $v['title'];
				}
			}
			if ( $open ) {
				$out[] = $this->finding( 'critical', "$slug $version: " . self::sample( $open, 3 ), array( 'subject' => $slug ) );
			}
		}
		return $looked ? $this->result( $out, "$looked plugins have no open vulnerability." ) : $this->skip( 'the vulnerability service returned no data' );
	}
}
