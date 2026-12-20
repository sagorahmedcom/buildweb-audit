<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

/** Removes every event of a hook that nothing listens to. */
final class UnscheduleDeadCron extends UnscheduleDuplicateCron {
	const ID = 'unschedule_dead_cron';

	protected function targets( array $params ) {
		if ( has_action( $params['hook'] ) ) {
			return array();
		}
		return array_values(
			array_filter(
				self::events(),
				static function ( $e ) use ( $params ) {
					return $e['hook'] === $params['hook'];
				}
			)
		);
	}
}
