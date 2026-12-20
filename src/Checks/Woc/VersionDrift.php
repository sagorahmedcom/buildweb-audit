<?php
namespace BuildWeb\Audit\Checks\Woc;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\WocCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class VersionDrift extends WocCheck {
	const ID     = 'woc.version_drift';
	const TITLE  = 'Extension compatibility';
	const WEIGHT = 5;
	const WHY    = 'Extensions not tested with the active WooCommerce release can break checkout.';
	const ADVICE = 'Update the listed extensions, testing on staging first.';
	public function run( Context $ctx ): CheckResult {
		$major = (int) ( defined( 'WC_VERSION' ) ? WC_VERSION : 0 );
		$old   = array();
		foreach ( $ctx->active_plugins as $file ) {
			$head = get_file_data( WP_PLUGIN_DIR . '/' . $file, array( 'tested' => 'WC tested up to' ) );
			if ( $head['tested'] && (int) $head['tested'] < $major - 1 ) {
				$old[] = Context::slug( $file ) . " ({$head['tested']})";
			}
		}
		return $old ? $this->issue( 'warning', "WooCommerce $major, not tested: " . self::sample( $old ) ) : $this->pass( 'Extensions are reasonably current.' );
	}
}
