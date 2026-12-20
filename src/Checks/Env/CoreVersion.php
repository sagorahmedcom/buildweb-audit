<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CoreVersion extends AbstractCheck {
	const ID     = 'env.core_version';
	const TITLE  = 'WordPress version';
	const WEIGHT = 9;
	const WHY    = 'Core updates carry security fixes.';
	const ADVICE = 'Back up, then update WordPress from Dashboard > Updates.';
	public function run( Context $ctx ): CheckResult {
		$data   = get_site_transient( 'update_core' );
		$latest = $data->updates[0]->current ?? null;
		if ( ! $latest ) {
			return $this->skip( 'WordPress has no update information yet' );
		}
		return version_compare( $ctx->wp_version, $latest, '<' )
			? $this->issue( 'warning', "Running {$ctx->wp_version}, latest is $latest." )
			: $this->pass( 'Up to date: ' . $ctx->wp_version );
	}
}
