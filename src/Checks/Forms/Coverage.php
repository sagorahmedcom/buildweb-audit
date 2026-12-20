<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Coverage extends AbstractCheck {
	const ID     = 'forms.coverage';
	const TITLE  = 'Form plugin coverage';
	const WEIGHT = 1;
	const WHY    = 'Says which forms this audit could and could not inspect.';
	public function run( Context $ctx ): CheckResult {
		$data  = \BuildWeb\Audit\Forms\Forms::collect();
		$notes = array();
		foreach ( $data['unsupported'] as $slug => $version ) {
			$notes[] = "$slug $version uses an unrecognised data format";
		}
		$only = \BuildWeb\Audit\Forms\Forms::detected_only();
		if ( $only ) {
			$notes[] = 'detected but not inspected: ' . implode( ', ', $only );
		}
		return $notes ? $this->skip( implode( '; ', $notes ) ) : $this->pass( count( $data['forms'] ) . ' forms readable.' );
	}
}
