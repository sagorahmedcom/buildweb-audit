<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class DeleteRevisions extends Strategy {
	const ID   = 'delete_revisions';
	const RISK = 'needs_review';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'keep'   => array(
					'type'    => 'integer',
					'minimum' => 0,
				),
				'max_id' => array( 'type' => 'integer' ),
			),
			'required'             => array( 'keep' ),
			'additionalProperties' => false,
		);
	}

	public function prepare( array $params ) {
		global $wpdb;
		$params['max_id'] = (int) $wpdb->get_var( "SELECT MAX(ID) FROM {$wpdb->posts}" );
		return $params;
	}

	private function ids( array $params ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_parent FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_name NOT LIKE %s AND ID <= %d ORDER BY post_parent, ID DESC", '%autosave%', $params['max_id'] ) );
		$seen = array();
		$ids  = array();
		foreach ( (array) $rows as $r ) {
			$seen[ $r->post_parent ] = ( $seen[ $r->post_parent ] ?? 0 ) + 1;
			if ( $seen[ $r->post_parent ] > (int) $params['keep'] ) {
				$ids[] = (int) $r->ID;
			}
		}
		return $ids;
	}

	public function undo_size( array $params ) {
		global $wpdb;
		$size = 0;
		foreach ( array_chunk( $this->ids( $params ), 500 ) as $chunk ) {
			$in    = implode( ',', $chunk );
			$size += (int) $wpdb->get_var( "SELECT SUM(LENGTH(post_content) + LENGTH(post_title) + LENGTH(post_excerpt) + 600) FROM {$wpdb->posts} WHERE ID IN ($in)" );
			$size += (int) $wpdb->get_var( "SELECT SUM(LENGTH(meta_value) + 100) FROM {$wpdb->postmeta} WHERE post_id IN ($in)" );
		}
		return (int) ( $size * 1.4 );
	}

	public function preview( array $params ) {
		$ids = $this->ids( $params );
		return array(
			'summary' => sprintf( 'Delete %1$d revisions, keeping the newest %2$d of each post.', count( $ids ), $params['keep'] ),
			'before'  => self::describe( $ids ),
			'after'   => array( 'count' => 0 ),
		);
	}

	public function snapshot( array $params ) {
		global $wpdb;
		$posts = array();
		$meta  = array();
		foreach ( array_chunk( $this->ids( $params ), 500 ) as $chunk ) {
			$in    = implode( ',', $chunk );
			$posts = array_merge( $posts, (array) $wpdb->get_results( "SELECT * FROM {$wpdb->posts} WHERE ID IN ($in)", ARRAY_A ) );
			$meta  = array_merge( $meta, (array) $wpdb->get_results( "SELECT * FROM {$wpdb->postmeta} WHERE post_id IN ($in)", ARRAY_A ) );
		}
		return array(
			'posts' => self::encode_rows( $posts ),
			'meta'  => self::encode_rows( $meta ),
		);
	}

	public function apply( array $params ) {
		$ids = $this->ids( $params );
		foreach ( $ids as $id ) {
			wp_delete_post_revision( $id );
		}
		return array( 'deleted' => count( $ids ) );
	}

	public function undo( array $payload ) {
		global $wpdb;
		$a = self::restore_rows( $wpdb->posts, $payload['posts'] );
		$b = self::restore_rows( $wpdb->postmeta, $payload['meta'] );
		wp_cache_flush();
		return is_wp_error( $a ) ? $a : $b;
	}
}
