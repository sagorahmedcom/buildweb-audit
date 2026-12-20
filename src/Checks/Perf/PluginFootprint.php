<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PluginFootprint extends AbstractCheck {
	const ID     = 'perf.plugin_footprint';
	const TITLE  = 'Per-plugin footprint';
	const WEIGHT = 3;
	const COST   = 'medium';
	const WHY    = 'Shows which plugins add the most hooks, assets, shortcodes and autoloaded data.';
	const ADVICE = 'Review the heaviest plugins and replace or remove the ones that earn little.';

	private static function owner( $file ) {
		$base = wp_normalize_path( WP_PLUGIN_DIR ) . '/';
		$file = wp_normalize_path( (string) $file );
		if ( 0 !== strpos( $file, $base ) ) {
			return null;
		}
		$rest = substr( $file, strlen( $base ) );
		return basename( strtok( $rest, '/' ), '.php' );
	}

	private static function file_of( $callback ) {
		try {
			if ( is_array( $callback ) ) {
				return ( new \ReflectionMethod( $callback[0], $callback[1] ) )->getFileName();
			}
			if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				list( $c, $m ) = explode( '::', $callback, 2 );
				return ( new \ReflectionMethod( $c, $m ) )->getFileName();
			}
			if ( is_object( $callback ) && ! $callback instanceof \Closure ) {
				return ( new \ReflectionMethod( $callback, '__invoke' ) )->getFileName();
			}
			return ( new \ReflectionFunction( $callback ) )->getFileName();
		} catch ( \ReflectionException $e ) {
			return null;
		}
	}

	public function run( Context $ctx ): CheckResult {
		global $wp_filter, $shortcode_tags, $wpdb;
		$data = array();
		$add  = static function ( $slug, $key, $n = 1 ) use ( &$data ) {
			if ( $slug && 'buildweb-audit' !== $slug ) {
				$data[ $slug ][ $key ] = ( $data[ $slug ][ $key ] ?? 0 ) + $n;
			}
		};
		foreach ( $wp_filter as $hook ) {
			foreach ( $hook->callbacks as $list ) {
				foreach ( $list as $cb ) {
					$add( self::owner( self::file_of( $cb['function'] ) ), 'hooks' );
				}
			}
		}
		foreach ( (array) $shortcode_tags as $cb ) {
			$add( self::owner( self::file_of( $cb ) ), 'shortcodes' );
		}
		foreach ( array( wp_scripts(), wp_styles() ) as $deps ) {
			foreach ( $deps->registered as $dep ) {
				if ( is_string( $dep->src ) && preg_match( '#/plugins/([^/]+)/#', $dep->src, $m ) ) {
					$add( $m[1], 'assets' );
				}
			}
		}
		$map = json_decode( (string) file_get_contents( BWA_DIR . 'data/capability-map.json' ), true ); // phpcs:ignore
		foreach ( $ctx->active_slugs() as $slug ) {
			$known    = ! empty( $map[ $slug ]['prefixes'] );
			$prefixes = $known ? $map[ $slug ]['prefixes'] : array( str_replace( '-', '_', $slug ) . '_' );
			foreach ( $prefixes as $p ) {
				$bytes = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE option_name LIKE %s AND autoload IN ('yes','on','auto','auto-on')", $wpdb->esc_like( $p ) . '%' ) );
				if ( $bytes ) {
					$add( $slug, 'autoload_bytes', $bytes );
					$data[ $slug ]['autoload_confidence'] = $known ? 'high' : 'low';
				}
			}
		}
		uasort(
			$data,
			static function ( $a, $b ) {
				return ( $b['hooks'] ?? 0 ) <=> ( $a['hooks'] ?? 0 );
			}
		);
		$lines = array();
		foreach ( $data as $slug => $d ) {
			$lines[] = sprintf( '%s: %d hooks, %d assets, %s autoloaded', $slug, $d['hooks'] ?? 0, $d['assets'] ?? 0, size_format( (int) ( $d['autoload_bytes'] ?? 0 ), 1 ) );
		}
		return $this->pass( $lines ? self::sample( $lines, 8 ) : 'No plugin footprint found.', array( 'plugins' => $data ) );
	}
}
