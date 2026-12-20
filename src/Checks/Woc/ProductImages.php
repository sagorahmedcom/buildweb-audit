<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ProductImages extends WocCheck {
	const ID     = 'woc.product_images';
	const TITLE  = 'Product image weight';
	const WEIGHT = 4;
	const COST   = 'medium';
	const WHY    = 'Heavy product images slow the pages that sell.';
	const ADVICE = 'Resize to the store image sizes and recompress.';
	public function run( Context $ctx ): CheckResult {
		$big = array();
		foreach ( get_posts(
			array(
				'post_type'   => 'product',
				'numberposts' => 300, // phpcs:ignore WordPress.WP.PostsPerPage
				'fields'      => 'ids',
			)
		) as $id ) {
			$file = get_attached_file( (int) get_post_thumbnail_id( $id ) );
			if ( $file && is_file( $file ) && filesize( $file ) > 500 * KB_IN_BYTES ) {
				$big[] = basename( $file );
			}
		}
		return $big ? $this->issue( 'warning', count( $big ) . ' product images over 500 KB: ' . self::sample( $big ) ) : $this->pass( 'Product images are reasonable.' );
	}
}
