<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class EmptyTerms extends AbstractCheck {
	const ID     = 'content.empty_terms';
	const TITLE  = 'Empty categories and tags';
	const WEIGHT = 2;
	const WHY    = 'Empty archives are thin pages.';
	const ADVICE = 'Delete unused terms or assign content to them.';
	public function run( Context $ctx ): CheckResult {
		$terms = get_terms(
			array(
				'taxonomy'   => array( 'category', 'post_tag' ),
				'hide_empty' => false,
			)
		);
		$empty = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
			if ( ! $t->count && (int) get_option( 'default_category' ) !== $t->term_id ) {
				$empty[] = $t->name;
			}
		}
		return $empty ? $this->issue( 'notice', count( $empty ) . ' empty: ' . self::sample( $empty ) ) : $this->pass( 'None.' );
	}
}
