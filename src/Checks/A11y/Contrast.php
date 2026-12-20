<?php
namespace BuildWeb\Audit\Checks\A11y;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Contrast extends AbstractCheck {
	const ID     = 'a11y.contrast';
	const TITLE  = 'Palette contrast';
	const WEIGHT = 4;
	const WHY    = 'Low contrast text is hard to read for many people.';
	const ADVICE = 'Darken or lighten the palette colour used for text.';

	private static function luminance( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return null;
		}
		$c = array_map(
			static function ( $v ) {
				$v = hexdec( $v ) / 255;
				return $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			},
			str_split( $hex, 2 )
		);
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	public function run( Context $ctx ): CheckResult {
		$styles = function_exists( 'wp_get_global_styles' ) ? wp_get_global_styles( array( 'color' ), array( 'transforms' => array( 'resolve-variables' ) ) ) : array();
		$fg     = isset( $styles['text'] ) ? self::luminance( $styles['text'] ) : null;
		$bg     = isset( $styles['background'] ) ? self::luminance( $styles['background'] ) : null;
		if ( null === $fg || null === $bg ) {
			return $this->skip( 'theme.json defines no plain text and background colours' );
		}
		$ratio = ( max( $fg, $bg ) + 0.05 ) / ( min( $fg, $bg ) + 0.05 );
		$text  = sprintf( 'Body text %s on %s is %.1f:1.', $styles['text'], $styles['background'], $ratio );
		return $ratio < 4.5 ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
