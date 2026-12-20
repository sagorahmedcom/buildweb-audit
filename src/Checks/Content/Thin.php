<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Thin extends AbstractCheck {
	const ID     = 'content.thin';
	const TITLE  = 'Thin posts';
	const WEIGHT = 4;
	const COST   = 'medium';
	const WHY    = 'Very short posts rarely rank and can lower the whole site.';
	const ADVICE = 'Expand, merge or retire the listed posts.';
	public function run( Context $ctx ): CheckResult {
		$min  = Env::threshold( 'thin_words', 150 );
		$thin = array();
		foreach ( get_posts(
			array(
				'numberposts' => 500, // phpcs:ignore WordPress.WP.PostsPerPage
				'post_status' => 'publish',
			)
		) as $p ) {
			if ( str_word_count( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ) ) < $min ) {
				$thin[] = $p->post_title ? $p->post_title : '#' . $p->ID;
			}
		}
		return $thin ? $this->issue( 'notice', count( $thin ) . " posts under $min words: " . self::sample( $thin ) ) : $this->pass( 'No thin posts.' );
	}
}
