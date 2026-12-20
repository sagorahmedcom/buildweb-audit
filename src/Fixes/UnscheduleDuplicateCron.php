<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

/** Keeps the earliest occurrence of a hook+args pair and removes the rest. */
class UnscheduleDuplicateCron extends Strategy {
	const ID   = 'unschedule_duplicate_cron';
	const RISK = 'needs_review';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array( 'hook' => array( 'type' => 'string' ) ),
			'required'             => array( 'hook' ),
			'additionalProperties' => false,
		);
	}

	/** Every scheduled event: hook, timestamp, args, schedule, interval, key. */
	public static function events() {
		$out = array();
		foreach ( (array) _get_cron_array() as $time => $hooks ) {
			foreach ( (array) $hooks as $hook => $items ) {
				foreach ( $items as $key => $e ) {
					$out[] = array(
						'hook'      => $hook,
						'timestamp' => (int) $time,
						'args'      => $e['args'],
						'schedule'  => $e['schedule'] ? $e['schedule'] : '',
						'interval'  => (int) ( $e['interval'] ?? 0 ),
						'key'       => $key,
					);
				}
			}
		}
		return $out;
	}

	/** Recurring events scheduled more than once with identical args. */
	public static function duplicates( $hook = null ) {
		$seen = array();
		$dup  = array();
		foreach ( self::events() as $e ) {
			if ( ! $e['schedule'] || ( null !== $hook && $e['hook'] !== $hook ) ) {
				continue;
			}
			$id = $e['hook'] . '|' . $e['key'];
			if ( isset( $seen[ $id ] ) ) {
				$dup[] = $e;
			}
			$seen[ $id ] = true;
		}
		return $dup;
	}

	protected function targets( array $params ) {
		return self::duplicates( $params['hook'] );
	}

	public function preview( array $params ) {
		$targets = $this->targets( $params );
		return array(
			'summary' => sprintf( 'Unschedule %1$d events of "%2$s".', count( $targets ), $params['hook'] ),
			// Only identity, not run times, which move on every cron tick.
			'before'  => array(
				'hook'      => $params['hook'],
				'to_remove' => count( $targets ),
			),
			'after'   => array( 'to_remove' => 0 ),
		);
	}

	public function snapshot( array $params ) {
		return array( 'events' => $this->targets( $params ) );
	}

	public function apply( array $params ) {
		$targets = $this->targets( $params );
		foreach ( $targets as $e ) {
			wp_unschedule_event( $e['timestamp'], $e['hook'], $e['args'] );
		}
		return array( 'removed' => count( $targets ) );
	}

	public function undo( array $payload ) {
		foreach ( $payload['events'] as $e ) {
			$time = max( $e['timestamp'], time() + 60 );
			if ( $e['schedule'] ) {
				wp_schedule_event( $time, $e['schedule'], $e['hook'], $e['args'] );
			} else {
				wp_schedule_single_event( $time, $e['hook'], $e['args'] );
			}
		}
		return true;
	}
}
