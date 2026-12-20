<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PhpFatals extends AbstractCheck {
	const ID     = 'ops.php_fatals';
	const TITLE  = 'Recent PHP fatal errors';
	const WEIGHT = 9;
	const COST   = 'heavy';
	const WHY    = 'Fatal errors mean something is broken for visitors or admins.';
	const ADVICE = 'Trace each fatal to its plugin or theme and fix or remove it.';
	public function run( Context $ctx ): CheckResult {
		$tail = Env::tail( Env::debug_log() ) . Env::tail( (string) ini_get( 'error_log' ) );
		if ( '' === $tail ) {
			return $this->skip( 'no readable error log' );
		}
		$fatals = array();
		if ( preg_match_all( '/^\[(\d{2}-\w{3}-\d{4}[^\]]*)\] PHP (?:Fatal|Parse) error:\s+(.+)$/m', $tail, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $line ) {
				if ( strtotime( $line[1] ) > time() - WEEK_IN_SECONDS ) {
					$fatals[] = substr( str_replace( ABSPATH, '', $line[2] ), 0, 160 );
				}
			}
		}
		$n = count( $fatals );
		return $n ? $this->issue( 'critical', "$n in the last 7 days: " . self::sample( array_values( array_unique( $fatals ) ), 3 ) ) : $this->pass( 'None in the last 7 days.' );
	}
}
