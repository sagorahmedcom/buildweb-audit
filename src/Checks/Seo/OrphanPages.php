<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OrphanPages extends AbstractCheck {
	const ID     = 'seo.orphan_pages';
	const TITLE  = 'Orphan pages';
	const WEIGHT = 3;
	const COST   = 'heavy';
	const WHY    = 'Pages nothing links to are hard for visitors and search engines to find.';
	const ADVICE = 'Link to each listed page from a menu or related content, or retire it.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$pages   = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => (int) \BuildWeb\Audit\Data\Settings::get( 'crawl_limit' ),
			)
		);
		$menu    = array_map( 'intval', (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object_id'" ) );
		$orphans = array();
		foreach ( $pages as $p ) {
			if ( in_array( $p->ID, $menu, true ) || (int) get_option( 'page_on_front' ) === $p->ID || (int) get_option( 'page_for_posts' ) === $p->ID ) {
				continue;
			}
			$path = '%' . $wpdb->esc_like( untrailingslashit( wp_make_link_relative( get_permalink( $p ) ) ) ) . '%';
			$n    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND ID <> %d AND post_content LIKE %s", $p->ID, $path ) );
			if ( ! $n ) {
				$orphans[] = $p->post_title ? $p->post_title : '#' . $p->ID;
			}
		}
		$note = 'Checked menus and post content of ' . count( $pages ) . ' pages; links built by templates or page builders are not seen.';
		return $orphans ? $this->issue( 'notice', self::sample( $orphans ) . '. ' . $note ) : $this->pass( $note );
	}
}
