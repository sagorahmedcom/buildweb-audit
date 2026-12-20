<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class LargeOriginals extends AbstractCheck {
	const ID     = 'media.large_originals';
	const TITLE  = 'Large original files';
	const WEIGHT = 5;
	const COST   = 'medium';
	const WHY    = 'Huge originals fill the disk and are sometimes served to visitors.';
	const ADVICE = 'Resize and recompress the listed images, then regenerate thumbnails.';
	public function run( Context $ctx ): CheckResult {
		$limit = Env::threshold( 'image_bytes', MB_IN_BYTES );
		$big   = array();
		foreach ( get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'numberposts'    => 1000, // phpcs:ignore WordPress.WP.PostsPerPage
				'fields'         => 'ids',
			)
		) as $id ) {
			$file = function_exists( 'wp_get_original_image_path' ) ? wp_get_original_image_path( $id ) : get_attached_file( $id );
			if ( $file && is_file( $file ) && filesize( $file ) > $limit ) {
				$big[] = basename( $file ) . ' (' . size_format( filesize( $file ), 1 ) . ')';
			}
		}
		return $big ? $this->issue( 'warning', count( $big ) . ' over ' . size_format( $limit ) . ': ' . self::sample( $big ) ) : $this->pass( 'No oversized originals.' );
	}
}
