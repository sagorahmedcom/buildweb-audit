<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class DeleteOrphanedMeta extends Strategy {
	const ID = 'delete_orphaned_meta';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'type'   => array(
					'type' => 'string',
					'enum' => array( 'post', 'comment', 'term', 'user' ),
				),
				'max_id' => array( 'type' => 'integer' ),
			),
			'required'             => array( 'type' ),
			'additionalProperties' => false,
		);
	}

	/** meta table, meta id column, foreign key, parent table, parent key. */
	public static function map( $type ) {
		global $wpdb;
		$map = array(
			'post'    => array( $wpdb->postmeta, 'meta_id', 'post_id', $wpdb->posts, 'ID' ),
			'comment' => array( $wpdb->commentmeta, 'meta_id', 'comment_id', $wpdb->comments, 'comment_ID' ),
			'term'    => array( $wpdb->termmeta, 'meta_id', 'term_id', $wpdb->terms, 'term_id' ),
			'user'    => array( $wpdb->usermeta, 'umeta_id', 'user_id', $wpdb->users, 'ID' ),
		);
		return $map[ $type ];
	}

	public static function from_sql( $type ) {
		list( $meta, , $fk, $parent, $pk ) = self::map( $type );
		return "FROM $meta m LEFT JOIN $parent p ON p.$pk = m.$fk WHERE p.$pk IS NULL";
	}

	public function prepare( array $params ) {
		global $wpdb;
		list( $meta, $id )  = self::map( $params['type'] );
		$params['max_id']   = (int) $wpdb->get_var( "SELECT MAX($id) FROM $meta" );
		return $params;
	}

	private function select( $columns, array $params ) {
		list( , $id ) = self::map( $params['type'] );
		return "SELECT $columns " . self::from_sql( $params['type'] ) . " AND m.$id <= " . (int) $params['max_id'];
	}

	public function undo_size( array $params ) {
		global $wpdb;
		return (int) ( 1.4 * (int) $wpdb->get_var( $this->select( 'SUM(LENGTH(m.meta_key) + LENGTH(m.meta_value) + 60)', $params ) ) );
	}

	private function ids( array $params ) {
		global $wpdb;
		list( , $id ) = self::map( $params['type'] );
		return array_map( 'intval', (array) $wpdb->get_col( $this->select( "m.$id", $params ) ) );
	}

	public function preview( array $params ) {
		$ids = $this->ids( $params );
		return array(
			'summary' => sprintf( 'Delete %1$d orphaned %2$s meta rows.', count( $ids ), $params['type'] ),
			'before'  => self::describe( $ids ),
			'after'   => array( 'count' => 0 ),
		);
	}

	public function snapshot( array $params ) {
		global $wpdb;
		return array(
			'type' => $params['type'],
			'rows' => self::encode_rows( (array) $wpdb->get_results( $this->select( 'm.*', $params ), ARRAY_A ) ),
		);
	}

	public function apply( array $params ) {
		global $wpdb;
		list( $meta, $id ) = self::map( $params['type'] );
		$ids               = $this->ids( $params );
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			$wpdb->query( "DELETE FROM $meta WHERE $id IN (" . implode( ',', $chunk ) . ')' );
		}
		wp_cache_flush();
		return array( 'deleted' => count( $ids ) );
	}

	public function undo( array $payload ) {
		return self::restore_rows( self::map( $payload['type'] )[0], $payload['rows'] );
	}
}
