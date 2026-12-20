<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class UrlSampler {
	/** Home, blog index, one post, one page, one per public type; capped. */
	public static function sample( $limit ) {
		$urls  = array( home_url( '/' ) );
		$posts = (int) get_option( 'page_for_posts' );
		if ( $posts ) {
			$urls[] = get_permalink( $posts );
		}
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			if ( 'attachment' === $type ) {
				continue;
			}
			$ids = get_posts(
				array(
					'post_type'   => $type,
					'numberposts' => 1,
					'fields'      => 'ids',
					'post_status' => 'publish',
				)
			);
			if ( $ids ) {
				$urls[] = get_permalink( $ids[0] );
			}
		}
		$urls = apply_filters( 'bwa_sample_urls', array_values( array_unique( array_filter( $urls ) ) ) );
		return array_slice( $urls, 0, max( 1, (int) $limit ) );
	}

	/** A larger, separately capped set for crawl-style checks. */
	public static function crawl_set( $limit ) {
		$ids = get_posts(
			array(
				'post_type'   => array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) ),
				'numberposts' => max( 1, (int) $limit ),
				'fields'      => 'ids',
				'post_status' => 'publish',
				'orderby'     => 'modified',
			)
		);
		return array_values( array_filter( array_map( 'get_permalink', $ids ) ) );
	}
}
