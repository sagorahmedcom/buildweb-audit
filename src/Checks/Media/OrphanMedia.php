<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OrphanMedia extends AbstractCheck {
	const ID     = 'media.orphan_media';
	const TITLE  = 'Unused media';
	const WEIGHT = 2;
	const COST   = 'heavy';
	const WHY    = 'Unused files take disk space and backup time.';
	const ADVICE = 'Verify each file is unused (widgets, options and CSS are not checked), back up, then delete.';
	const RISK   = 'do_not_touch';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$rows    = (array) $wpdb->get_results( "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_parent = 0 LIMIT 500" );
		$orphans = array();
		foreach ( $rows as $r ) {
			$file = get_post_meta( $r->ID, '_wp_attached_file', true );
			if ( ! $file ) {
				continue;
			}
			$stem = '%' . $wpdb->esc_like( preg_replace( '/\.[^.]+$/', '', $file ) ) . '%';
			$used = $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->posts} WHERE post_type <> 'attachment' AND post_content LIKE %s LIMIT 1", $stem ) )
				|| $wpdb->get_var( $wpdb->prepare( "SELECT 1 FROM {$wpdb->postmeta} WHERE post_id <> %d AND ( (meta_key = '_thumbnail_id' AND meta_value = %s) OR (meta_key = '_elementor_data' AND meta_value LIKE %s) OR (meta_key = '_product_image_gallery' AND meta_value LIKE %s) ) LIMIT 1", $r->ID, (string) $r->ID, '%"id":' . (int) $r->ID . '%', '%' . (int) $r->ID . '%' ) )
				|| (int) get_option( 'site_icon' ) === (int) $r->ID || (int) get_theme_mod( 'custom_logo' ) === (int) $r->ID;
			if ( ! $used ) {
				$orphans[] = $r->post_title ? $r->post_title : '#' . $r->ID;
			}
		}
		return $orphans ? $this->issue( 'notice', count( $orphans ) . ' appear unused (low confidence): ' . self::sample( $orphans ) ) : $this->pass( 'No obviously unused media.' );
	}
}
