<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MissingAlt extends AbstractCheck {
	const ID     = 'media.missing_alt';
	const TITLE  = 'Images missing alt text';
	const WEIGHT = 7;
	const WHY    = 'Screen reader users and search engines rely on alt text.';
	const ADVICE = 'Describe each listed image in the Media Library.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'" );
		if ( ! $total ) {
			return $this->skip( 'no images in the media library' );
		}
		$from = "FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attachment_image_alt' WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%' AND (m.meta_value IS NULL OR m.meta_value = '')";
		$n    = (int) $wpdb->get_var( "SELECT COUNT(*) $from" );
		$pct  = (int) round( 100 * $n / $total );
		if ( $pct <= Env::threshold( 'alt_missing_pct', 10 ) ) {
			return $this->pass( "$pct% of $total images lack alt text." );
		}
		$worst = (array) $wpdb->get_col( "SELECT p.post_title $from ORDER BY p.post_parent DESC, p.ID DESC LIMIT 10" );
		return $this->issue(
			$pct > 50 ? 'warning' : 'notice',
			"$pct% of $total images lack alt text, e.g. " . self::sample( $worst ),
			array(
				'metrics' => array(
					'missing' => $n,
					'total'   => $total,
				),
			)
		);
	}
}
