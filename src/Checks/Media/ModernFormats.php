<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ModernFormats extends AbstractCheck {
	const ID     = 'media.modern_formats';
	const TITLE  = 'WebP and AVIF';
	const WEIGHT = 5;
	const WHY    = 'WebP and AVIF are much smaller than JPEG and PNG.';
	const ADVICE = 'Convert images with an optimiser plugin or the image_editor_output_format filter.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$old       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png')" );
		$new       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/webp','image/avif')" );
		$optimiser = array_intersect( $ctx->active_slugs(), array( 'ewww-image-optimizer', 'imagify', 'smush', 'shortpixel-image-optimiser', 'webp-express', 'litespeed-cache', 'webp-converter-for-media', 'performance-lab', 'webp-uploads' ) );
		if ( $old <= 10 || $optimiser ) {
			return $this->pass( $optimiser ? 'Handled by ' . implode( ', ', $optimiser ) : 'Few legacy images.' );
		}
		return $this->issue( 'notice', "$old JPEG/PNG images, $new WebP/AVIF, no converter active." );
	}
}
