<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MissingExcerpts extends AbstractCheck {
	const ID     = 'content.missing_excerpts';
	const TITLE  = 'Missing excerpts';
	const WEIGHT = 1;
	const WHY    = 'Where the theme shows excerpts, automatic ones often cut mid-sentence.';
	const ADVICE = 'Write excerpts for important posts.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$dir  = $ctx->theme->get_template_directory();
		$uses = false;
		foreach ( (array) glob( $dir . '/{*.php,template-parts/*.php,templates/*.html,parts/*.html}', GLOB_BRACE ) as $file ) {
			$uses = $uses || preg_match( '/the_excerpt|wp:post-excerpt/', (string) file_get_contents( $file ) ); // phpcs:ignore
		}
		if ( ! $uses ) {
			return $this->skip( 'the theme does not appear to show excerpts' );
		}
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'post' AND post_excerpt = ''" );
		return $n ? $this->issue( 'notice', "$n posts without an excerpt." ) : $this->pass( 'All have excerpts.' );
	}
}
