<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OversizedDimensions extends AbstractCheck {
	const ID     = 'media.oversized_dimensions';
	const TITLE  = 'Images wider than any size used';
	const WEIGHT = 3;
	const COST   = 'medium';
	const WHY    = 'Pixels beyond the largest registered size are never needed.';
	const ADVICE = 'Downscale the originals.';
	public function run( Context $ctx ): CheckResult {
		$max = max( array_merge( array( 1920 ), wp_list_pluck( wp_get_registered_image_subsizes(), 'width' ) ) );
		$n   = 0;
		foreach ( get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'numberposts'    => 1000, // phpcs:ignore WordPress.WP.PostsPerPage
				'fields'         => 'ids',
			)
		) as $id ) {
			$meta = wp_get_attachment_metadata( $id );
			$n   += ( ( $meta['width'] ?? 0 ) > $max * 1.25 ) ? 1 : 0;
		}
		return $n ? $this->issue( 'notice', "$n images are much wider than {$max}px." ) : $this->pass( "All within {$max}px." );
	}
}
