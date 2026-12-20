<?php
namespace BuildWeb\Audit\Cli;

use BuildWeb\Audit\Abilities\Operations;

defined( 'ABSPATH' ) || exit;

/**
 * Audit this site. There is deliberately no command that approves a fix.
 *
 * ## EXAMPLES
 *
 *     wp bwa run-audit --profile=quick --user=1
 *     wp bwa get-findings --min_severity=warning --user=1
 */
final class Command {
	public function __invoke( $args, $assoc ) {
		$ops  = Operations::all();
		$name = $args[0] ?? '';
		if ( ! isset( $ops[ $name ] ) ) {
			\WP_CLI::error( 'Usage: wp bwa <' . implode( '|', array_keys( $ops ) ) . '> [--key=value] --user=<admin>' );
		}
		$props = $ops[ $name ]['schema']['properties'];
		foreach ( $assoc as $key => $value ) {
			if ( isset( $props[ $key ] ) && 'array' === $props[ $key ]['type'] ) {
				$assoc[ $key ] = array_filter( explode( ',', $value ) );
			}
		}
		$valid = rest_validate_value_from_schema( $assoc, $ops[ $name ]['schema'], 'input' );
		if ( is_wp_error( $valid ) ) {
			\WP_CLI::error( $valid );
		}
		$out = Operations::run( $name, rest_sanitize_value_from_schema( $assoc, $ops[ $name ]['schema'] ), 'cli' );
		if ( is_wp_error( $out ) ) {
			\WP_CLI::error( $out );
		}
		\WP_CLI::line( wp_json_encode( $out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}
}
