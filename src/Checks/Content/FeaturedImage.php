<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class FeaturedImage extends AbstractCheck {
	const ID     = 'content.featured_image';
	const TITLE  = 'Missing featured images';
	const WEIGHT = 3;
	const WHY    = 'Posts without an image look broken in listings and social shares.';
	const ADVICE = 'Add featured images.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		if ( ! current_theme_supports( 'post-thumbnails' ) ) {
			return $this->skip( 'the theme does not use featured images' );
		}
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_thumbnail_id' WHERE p.post_type = 'post' AND p.post_status = 'publish' AND m.meta_id IS NULL" );
		return $n ? $this->issue( 'notice', "$n published posts have none." ) : $this->pass( 'All posts have one.' );
	}
}
