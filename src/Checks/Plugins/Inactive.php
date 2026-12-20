<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Inactive extends AbstractCheck {
	const ID     = 'plugins.inactive';
	const TITLE  = 'Inactive plugins';
	const WEIGHT = 4;
	const WHY    = 'Inactive plugins are still code on disk that can be exploited and need updates.';
	const ADVICE = 'Delete the plugins you do not plan to use again, after checking none hold data you need.';
	public function run( Context $ctx ): CheckResult {
		$inactive = array();
		foreach ( array_diff_key( $ctx->plugins, array_flip( $ctx->active_plugins ) ) as $data ) {
			$inactive[] = $data['Name'];
		}
		return $inactive ? $this->issue( 'notice', count( $inactive ) . ' inactive: ' . self::sample( $inactive ) ) : $this->pass( 'None.' );
	}
}
