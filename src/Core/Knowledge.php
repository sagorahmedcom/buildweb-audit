<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

/** The curated JSON files. Sites can add entries through the filters. */
final class Knowledge {
	private static function load( $name ) {
		$data = json_decode( (string) file_get_contents( BWA_DIR . "data/$name.json" ), true ); // phpcs:ignore
		return is_array( $data ) ? $data : array();
	}

	public static function capabilities() {
		return apply_filters( 'bwa_capability_map', self::load( 'capability-map' ) );
	}

	public static function replacements() {
		return apply_filters( 'bwa_replacements', self::load( 'replacements' ) );
	}
}
