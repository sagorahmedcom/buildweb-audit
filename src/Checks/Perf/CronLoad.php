<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CronLoad extends AbstractCheck {
	const ID     = 'perf.cron_load';
	const TITLE  = 'Cron load';
	const WEIGHT = 6;
	const WHY    = 'Very frequent or very numerous events keep the server busy, especially on shared hosting.';
	const ADVICE = 'Reduce the frequency of the listed events in their plugin settings, and run wp-cron from a server cron with DISABLE_WP_CRON.';
	public function run( Context $ctx ): CheckResult {
		$events   = \BuildWeb\Audit\Fixes\UnscheduleDuplicateCron::events();
		$frequent = array();
		foreach ( $events as $e ) {
			if ( $e['interval'] && $e['interval'] < HOUR_IN_SECONDS ) {
				$frequent[ $e['hook'] ] = $e['interval'];
			}
		}
		$disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$text     = sprintf( '%d events, %d more often than hourly, DISABLE_WP_CRON %s. %s', count( $events ), count( $frequent ), $disabled ? 'on' : 'off', self::sample( array_keys( $frequent ) ) );
		$heavy    = count( $events ) > Env::threshold( 'cron_events', 100 ) || count( $frequent ) > Env::threshold( 'cron_frequent', 3 );
		return $heavy ? $this->issue( 'warning', $text, array( 'metrics' => array( 'frequent' => $frequent ) ) ) : $this->pass( $text );
	}
}
