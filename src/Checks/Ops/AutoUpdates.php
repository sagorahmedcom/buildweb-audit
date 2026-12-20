<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AutoUpdates extends AbstractCheck {
	const ID     = 'ops.auto_updates';
	const TITLE  = 'Automatic updates';
	const WEIGHT = 4;
	const WHY    = 'Security releases should not wait for someone to log in.';
	const ADVICE = 'Enable automatic updates for trusted plugins, or update on a schedule.';
	public function run( Context $ctx ): CheckResult {
		$auto     = count( (array) get_site_option( 'auto_update_plugins', array() ) );
		$total    = count( $ctx->active_plugins );
		$core_off = ( defined( 'AUTOMATIC_UPDATER_DISABLED' ) && AUTOMATIC_UPDATER_DISABLED ) || ( defined( 'WP_AUTO_UPDATE_CORE' ) && false === WP_AUTO_UPDATE_CORE );
		$text     = "$auto of $total active plugins auto-update; core auto-updates " . ( $core_off ? 'off' : 'on' ) . '.';
		return $core_off ? $this->issue( 'warning', $text ) : ( $total && ! $auto ? $this->issue( 'notice', $text ) : $this->pass( $text ) );
	}
}
