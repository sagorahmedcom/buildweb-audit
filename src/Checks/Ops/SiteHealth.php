<?php
namespace BuildWeb\Audit\Checks\Ops;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class SiteHealth extends AbstractCheck {
	const ID     = 'ops.site_health';
	const TITLE  = 'Site Health critical issues';
	const WEIGHT = 6;
	const WHY    = 'Core already tests some things; its critical results belong here too.';
	const ADVICE = 'Open Tools > Site Health and follow the critical items.';
	public function run( Context $ctx ): CheckResult {
		$data = json_decode( (string) get_transient( 'health-check-site-status-result' ), true );
		if ( ! is_array( $data ) ) {
			return $this->skip( 'open Tools > Site Health once so WordPress records its results' );
		}
		$n = (int) ( $data['critical'] ?? 0 );
		return $n ? $this->issue( 'warning', "$n critical issues reported by Site Health." ) : $this->pass( 'No critical issues.' );
	}
}
