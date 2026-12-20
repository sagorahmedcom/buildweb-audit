<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

/** Small shared measurements. */
final class Env {
	public static function threshold( $key, $fallback ) {
		return apply_filters( 'bwa_threshold', $fallback, $key );
	}

	/** True for staging/dev sites, including ones that never set an environment type. */
	public static function is_non_production( Context $ctx ) {
		if ( in_array( $ctx->environment, array( 'staging', 'development' ), true ) ) {
			return true;
		}
		return (bool) preg_match( '#^(test|staging|stage|dev)\.#', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}

	/** Recursive size of a directory, bounded by file count. Returns array( bytes, files, complete ). */
	public static function dir_size( $dir, $max = 50000 ) {
		$bytes = 0;
		$n     = 0;
		if ( is_dir( $dir ) ) {
			$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD );
			foreach ( $it as $file ) {
				if ( ++$n > $max ) {
					return array( $bytes, $n, false );
				}
				$bytes += $file->isFile() ? $file->getSize() : 0;
			}
		}
		return array( $bytes, $n, true );
	}

	/** Last bytes of a file. */
	public static function tail( $file, $bytes = 200000 ) {
		if ( ! is_readable( $file ) || ! filesize( $file ) ) {
			return '';
		}
		return (string) file_get_contents( $file, false, null, max( 0, filesize( $file ) - $bytes ) ); // phpcs:ignore
	}

	public static function debug_log() {
		return is_string( WP_DEBUG_LOG ) ? WP_DEBUG_LOG : WP_CONTENT_DIR . '/debug.log';
	}

	public static function table_exists( $table ) {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB
	}
}
