<?php
namespace BuildWeb\Audit\Checks\Perf;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class SlowQueries extends AbstractCheck {
	const ID       = 'perf.slow_queries';
	const TITLE    = 'Slow database queries';
	const WEIGHT   = 5;
	const REQUIRES = array( 'query_monitor' );
	const WHY      = 'Slow queries hold up every page that runs them.';
	const ADVICE   = 'Open Query Monitor on the affected page and fix or replace the component that runs the query.';
	public function run( Context $ctx ): CheckResult {
		$collector = \QM_Collectors::get( 'db_queries' );
		if ( $collector && method_exists( $collector, 'process' ) ) {
			$collector->process();
		}
		$data = $collector ? $collector->get_data() : null;
		$rows = is_object( $data ) ? ( $data->rows ?? $data->dbs ?? null ) : ( $data['rows'] ?? null );
		if ( ! is_array( $rows ) ) {
			return $this->skip( 'Query Monitor collected no queries for this request' );
		}
		$slow = array();
		foreach ( $rows as $r ) {
			if ( is_array( $r ) && ( $r['ltime'] ?? 0 ) > Env::threshold( 'slow_query', 0.05 ) ) {
				$slow[] = round( $r['ltime'] * 1000 ) . ' ms ' . substr( $r['sql'] ?? '', 0, 80 );
			}
		}
		return $slow ? $this->issue( 'warning', 'Measured on the audit request only: ' . self::sample( $slow, 3 ) ) : $this->pass( 'No slow queries on the audit request.' );
	}
}
