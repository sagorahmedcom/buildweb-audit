<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class Registry {
	const DOMAINS = array( 'env', 'db', 'perf', 'vitals', 'seo', 'content', 'media', 'forms', 'plugins', 'security', 'a11y', 'privacy', 'ops', 'woc' );

	/** @return array id => class name. Drop a class into src/Checks/{Domain}/ to add a check. */
	public static function all() {
		static $found = null;
		if ( null === $found ) {
			$found = array();
			foreach ( glob( BWA_DIR . 'src/Checks/*/*.php' ) as $file ) {
				$found[] = 'BuildWeb\\Audit\\Checks\\' . basename( dirname( $file ) ) . '\\' . basename( $file, '.php' );
			}
		}
		$out = array();
		foreach ( apply_filters( 'bwa_checks', $found ) as $class_name ) {
			if ( ! class_exists( $class_name ) || ! is_subclass_of( $class_name, Check::class ) ) {
				continue;
			}
			if ( ( new \ReflectionClass( $class_name ) )->isAbstract() ) {
				continue;
			}
			$out[ $class_name::id() ] = $class_name;
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				$order = array_flip( self::DOMAINS );
				return array( $order[ $a::domain() ] ?? 99, $a::id() ) <=> array( $order[ $b::domain() ] ?? 99, $b::id() );
			}
		);
		return $out;
	}

	public static function profiles() {
		$profiles = array(
			'quick' => array( 'cost' => array( 'cheap' ) ),
			'full'  => array(),
		);
		foreach ( self::DOMAINS as $domain ) {
			$profiles[ $domain ] = array( 'domains' => array( $domain ) );
		}
		return apply_filters( 'bwa_profiles', $profiles );
	}

	/** @return array id => class, filtered by profile, domains and check IDs. */
	public static function resolve( $profile = 'full', array $domains = array(), array $checks = array() ) {
		$profiles = self::profiles();
		$preset   = isset( $profiles[ $profile ] ) ? $profiles[ $profile ] : array();
		return array_filter(
			self::all(),
			static function ( $class_name ) use ( $preset, $domains, $checks ) {
				if ( ! empty( $preset['cost'] ) && ! in_array( $class_name::cost(), $preset['cost'], true ) ) {
					return false;
				}
				if ( ! empty( $preset['domains'] ) && ! in_array( $class_name::domain(), $preset['domains'], true ) ) {
					return false;
				}
				if ( ! empty( $preset['checks'] ) && ! in_array( $class_name::id(), $preset['checks'], true ) ) {
					return false;
				}
				if ( $domains && ! in_array( $class_name::domain(), $domains, true ) ) {
					return false;
				}
				return ! $checks || in_array( $class_name::id(), $checks, true );
			}
		);
	}
}
