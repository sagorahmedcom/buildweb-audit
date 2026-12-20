<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class DeleteExpiredTransients extends Strategy {
	const ID = 'delete_expired_transients';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array( 'before' => array( 'type' => 'integer' ) ),
			'additionalProperties' => false,
		);
	}

	public function prepare( array $params ) {
		$params['before'] = time();
		return $params;
	}

	/** Option names (timeout and value rows) of transients expired before the cut-off. */
	public static function names( $before ) {
		global $wpdb;
		$out = array();
		foreach ( array( '_transient_', '_site_transient_' ) as $prefix ) {
			$timeouts = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
					$wpdb->esc_like( $prefix . 'timeout_' ) . '%',
					$before
				)
			);
			foreach ( (array) $timeouts as $name ) {
				$out[] = $name;
				$out[] = $prefix . substr( $name, strlen( $prefix . 'timeout_' ) );
			}
		}
		return $out;
	}

	private function rows( array $params ) {
		global $wpdb;
		$rows = array();
		foreach ( array_chunk( self::names( (int) $params['before'] ), 200 ) as $chunk ) {
			$in   = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
			$rows = array_merge( $rows, (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->options} WHERE option_name IN ($in)", $chunk ), ARRAY_A ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
		}
		return $rows;
	}

	public function undo_size( array $params ) {
		global $wpdb;
		$size = 0;
		foreach ( array_chunk( self::names( (int) $params['before'] ), 500 ) as $chunk ) {
			$in    = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
			$size += (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(LENGTH(option_name) + LENGTH(option_value)) FROM {$wpdb->options} WHERE option_name IN ($in)", $chunk ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
		}
		return (int) ( $size * 1.4 );
	}

	public function preview( array $params ) {
		$ids = wp_list_pluck( $this->rows( $params ), 'option_name' );
		return array(
			'summary' => sprintf( 'Delete %d expired transient option rows.', count( $ids ) ),
			'before'  => self::describe( $ids ),
			'after'   => array( 'count' => 0 ),
		);
	}

	public function snapshot( array $params ) {
		return array( 'rows' => self::encode_rows( $this->rows( $params ) ) );
	}

	public function apply( array $params ) {
		global $wpdb;
		$names = wp_list_pluck( $this->rows( $params ), 'option_name' );
		foreach ( $names as $name ) {
			$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) );
			wp_cache_delete( $name, 'options' );
		}
		wp_cache_delete( 'alloptions', 'options' );
		return array( 'deleted' => count( $names ) );
	}

	public function undo( array $payload ) {
		global $wpdb;
		// option_id is left out so a reused ID cannot overwrite another option.
		$rows   = array_map(
			static function ( $r ) {
				unset( $r['option_id'] );
				return $r;
			},
			$payload['rows']
		);
		$result = self::restore_rows( $wpdb->options, $rows );
		wp_cache_flush();
		return $result;
	}
}
