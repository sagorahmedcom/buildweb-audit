<?php
namespace BuildWeb\Audit\Checks\A11y;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class FocusOutline extends AbstractCheck {
	const ID     = 'a11y.focus_outline';
	const TITLE  = 'Focus outline removed';
	const WEIGHT = 5;
	const WHY    = 'Keyboard users cannot see where they are without a focus indicator.';
	const ADVICE = 'Remove outline:none, or add a visible :focus-visible style.';
	public function run( Context $ctx ): CheckResult {
		$css = '';
		foreach ( array_unique( array( get_template_directory(), get_stylesheet_directory() ) ) as $dir ) {
			$css .= is_file( "$dir/style.css" ) ? (string) file_get_contents( "$dir/style.css" ) : ''; // phpcs:ignore
		}
		if ( preg_match( '/:focus[^{}]*\{[^{}]*outline\s*:\s*(none|0)\b/i', $css ) && false === strpos( $css, ':focus-visible' ) ) {
			return $this->issue( 'warning', 'The theme stylesheet removes focus outlines without a replacement.' );
		}
		return $this->pass( 'No blanket removal in the theme stylesheet.' );
	}
}
