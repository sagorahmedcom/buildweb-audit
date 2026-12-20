<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class DeleteSpamTrash extends Strategy {
	const ID = 'delete_spam_comments';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array( 'max_id' => array( 'type' => 'integer' ) ),
			'additionalProperties' => false,
		);
	}

	public function prepare( array $params ) {
		global $wpdb;
		$params['max_id'] = (int) $wpdb->get_var( "SELECT MAX(comment_ID) FROM {$wpdb->comments}" );
		return $params;
	}

	private function ids( array $params ) {
		global $wpdb;
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash') AND comment_ID <= %d", $params['max_id'] ) ) );
	}

	public function undo_size( array $params ) {
		return count( $this->ids( $params ) ) * 2000;
	}

	public function preview( array $params ) {
		$ids = $this->ids( $params );
		return array(
			'summary' => sprintf( 'Permanently delete %d spam and trashed comments.', count( $ids ) ),
			'before'  => self::describe( $ids ),
			'after'   => array( 'count' => 0 ),
		);
	}

	public function snapshot( array $params ) {
		global $wpdb;
		$comments = array();
		$meta     = array();
		foreach ( array_chunk( $this->ids( $params ), 500 ) as $chunk ) {
			$in       = implode( ',', $chunk );
			$comments = array_merge( $comments, (array) $wpdb->get_results( "SELECT * FROM {$wpdb->comments} WHERE comment_ID IN ($in)", ARRAY_A ) );
			$meta     = array_merge( $meta, (array) $wpdb->get_results( "SELECT * FROM {$wpdb->commentmeta} WHERE comment_id IN ($in)", ARRAY_A ) );
		}
		return array(
			'comments' => self::encode_rows( $comments ),
			'meta'     => self::encode_rows( $meta ),
		);
	}

	public function apply( array $params ) {
		$ids = $this->ids( $params );
		foreach ( $ids as $id ) {
			wp_delete_comment( $id, true );
		}
		return array( 'deleted' => count( $ids ) );
	}

	public function undo( array $payload ) {
		global $wpdb;
		$a = self::restore_rows( $wpdb->comments, $payload['comments'] );
		$b = self::restore_rows( $wpdb->commentmeta, $payload['meta'] );
		wp_cache_flush();
		return is_wp_error( $a ) ? $a : $b;
	}
}
