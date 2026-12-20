<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class MustUse extends AbstractCheck {
	const ID     = 'plugins.must_use';
	const TITLE  = 'Must-use plugins';
	const WEIGHT = 1;
	const WHY    = 'Must-use plugins run always and are easy to forget about.';
	public function run( Context $ctx ): CheckResult {
		$mu = wp_list_pluck( get_mu_plugins(), 'Name' );
		return $this->pass( $mu ? 'Present: ' . self::sample( array_values( $mu ), 10 ) : 'None.', array( 'mu_plugins' => $mu ) );
	}
}
