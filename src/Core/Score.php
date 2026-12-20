<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class Score {
	const RANK = array(
		'pass'     => 0,
		'skipped'  => 1,
		'error'    => 2,
		'notice'   => 3,
		'warning'  => 4,
		'critical' => 5,
	);

	public static function points( $status ) {
		$map = array(
			'pass'     => 100,
			'notice'   => 85,
			'warning'  => 50,
			'critical' => 0,
		);
		return isset( $map[ $status ] ) ? $map[ $status ] : null;
	}

	/** @param array $checks List of array( status, weight ). */
	public static function domain( array $checks ) {
		$sum      = 0;
		$weight   = 0;
		$critical = false;
		foreach ( $checks as $c ) {
			$points = self::points( $c[0] );
			if ( null === $points ) {
				continue;
			}
			$sum     += $points * $c[1];
			$weight  += $c[1];
			$critical = $critical || 'critical' === $c[0];
		}
		if ( ! $weight ) {
			return null;
		}
		$score = (int) round( $sum / $weight );
		return $critical ? min( 69, $score ) : $score;
	}

	public static function domain_weights() {
		return apply_filters(
			'bwa_domain_weights',
			array(
				'security' => 1.5,
				'perf'     => 1.3,
				'vitals'   => 1.3,
				'db'       => 1.2,
				'seo'      => 1.2,
				'forms'    => 1.2,
				'woc'      => 1.2,
				'env'      => 1.0,
				'ops'      => 1.0,
				'plugins'  => 1.0,
				'media'    => 0.9,
				'a11y'     => 0.9,
				'privacy'  => 0.9,
				'content'  => 0.8,
			)
		);
	}

	/** @param array $domains domain => score|null. */
	public static function overall( array $domains ) {
		$weights = self::domain_weights();
		$sum     = 0;
		$total   = 0;
		foreach ( $domains as $domain => $score ) {
			if ( null === $score ) {
				continue;
			}
			$w      = isset( $weights[ $domain ] ) ? $weights[ $domain ] : 1.0;
			$sum   += $score * $w;
			$total += $w;
		}
		return $total ? (int) round( $sum / $total ) : null;
	}

	public static function band( $score ) {
		if ( null === $score ) {
			return 'none';
		}
		return $score >= 90 ? 'green' : ( $score >= 70 ? 'amber' : 'red' );
	}
}
