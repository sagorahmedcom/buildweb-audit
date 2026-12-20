<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

// Table and column names are internal constants; values go through prepare().
// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

/** A closed, registered, reversible change. Never free-form code. */
abstract class Strategy {
	const ID   = '';
	const RISK = 'safe';

	abstract public function schema();

	/** Pins the params at request time (cut-offs) so the preview stays stable. */
	public function prepare( array $params ) {
		return $params;
	}

	/** Cheap estimate, in bytes, of the undo payload. */
	public function undo_size( array $params ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		return 0;
	}

	/** @return array|\WP_Error summary, before, after. Must depend only on site state and params. */
	abstract public function preview( array $params );

	/** Everything needed to undo. Taken before apply(). */
	abstract public function snapshot( array $params );

	/** @return array|\WP_Error The state afterwards. */
	abstract public function apply( array $params );

	abstract public function undo( array $payload );

	protected static function encode_rows( array $rows ) {
		foreach ( $rows as &$row ) {
			foreach ( $row as &$v ) {
				$v = null === $v ? null : base64_encode( $v ); // phpcs:ignore -- binary-safe JSON storage.
			}
		}
		return $rows;
	}

	protected static function restore_rows( $table, array $rows ) {
		global $wpdb;
		$failed = 0;
		foreach ( $rows as $row ) {
			foreach ( $row as &$v ) {
				$v = null === $v ? null : base64_decode( $v ); // phpcs:ignore
			}
			unset( $v );
			$failed += false === $wpdb->replace( $table, $row ) ? 1 : 0;
		}
		return $failed ? new \WP_Error( 'bwa_restore', sprintf( '%d rows could not be restored.', $failed ) ) : true;
	}

	/** Summary of a set of IDs: count, sample and digest. */
	protected static function describe( array $ids ) {
		sort( $ids );
		return array(
			'count'  => count( $ids ),
			'sample' => array_slice( $ids, 0, 20 ),
			'digest' => md5( implode( ',', $ids ) ),
		);
	}
}
