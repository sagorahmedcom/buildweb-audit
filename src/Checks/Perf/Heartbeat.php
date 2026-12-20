<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Heartbeat extends AbstractCheck {
	const ID     = 'perf.heartbeat';
	const TITLE  = 'Heartbeat interval';
	const WEIGHT = 2;
	const WHY    = 'The admin heartbeat sends a request every few seconds for every open tab.';
	const ADVICE = 'Set the heartbeat interval to 60 seconds or more.';
	public function run( Context $ctx ): CheckResult {
		$settings = apply_filters( 'heartbeat_settings', array() ); // phpcs:ignore WordPress.NamingConventions
		$interval = (int) ( $settings['interval'] ?? 60 );
		return $interval < 30 ? $this->issue( 'notice', "Set to $interval seconds." ) : $this->pass( 'Default or slower.' );
	}
}
