<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class SiteType {
	/** Derived from facts, never asked for. */
	public static function derive( array $facts ) {
		if ( ! empty( $facts['woocommerce'] ) ) {
			return 'shop';
		}
		if ( ! empty( $facts['membership'] ) ) {
			return 'membership';
		}
		if ( $facts['custom_types'] >= 4 || $facts['pages'] > 200 ) {
			return 'complex';
		}
		if ( $facts['posts'] > 20 && $facts['posts'] > $facts['pages'] ) {
			return 'blog';
		}
		return 'brochure';
	}
}
