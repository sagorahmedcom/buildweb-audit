<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CronReachable extends AbstractCheck {
	const ID     = 'env.cron_reachable';
	const TITLE  = 'wp-cron reachable';
	const WEIGHT = 6;
	const WHY    = 'If wp-cron cannot be reached, scheduled posts, backups and emails stop.';
	const ADVICE = 'Allow loopback requests to wp-cron.php or set up a server cron job.';
	public function run( Context $ctx ): CheckResult {
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return $this->pass( 'WP-Cron is disabled; a server cron is expected.' );
		}
		$res = $ctx->fetcher->get( site_url( 'wp-cron.php?bwa_probe=1' ) );
		if ( 200 === $res['code'] ) {
			return $this->pass( 'Reachable.' );
		}
		return $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
	}
}
