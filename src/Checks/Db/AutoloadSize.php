<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AutoloadSize extends AbstractCheck {
	const ID     = 'db.autoload_size';
	const TITLE  = 'Autoloaded options size';
	const WEIGHT = 10;
	const WHY    = 'Autoloaded options are read into memory on every single request.';
	const ADVICE = 'Find which plugin owns the largest options and stop autoloading the ones not needed on every page.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$values = \BuildWeb\Audit\Fixes\DisableAutoload::autoload_values();
		$in     = "'" . implode( "','", $values ) . "'";
		$size   = (int) $wpdb->get_var( "SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ($in)" );
		$top    = (array) $wpdb->get_results( "SELECT option_name AS n, LENGTH(option_value) AS s FROM {$wpdb->options} WHERE autoload IN ($in) ORDER BY s DESC LIMIT 10" );
		$names  = array();
		$big    = array();
		foreach ( $top as $o ) {
			$names[] = $o->n . ' (' . size_format( $o->s, 1 ) . ')';
			if ( $o->s > 50 * KB_IN_BYTES && ! in_array( $o->n, \BuildWeb\Audit\Fixes\DisableAutoload::PROTECTED_OPTIONS, true ) ) {
				$big[] = $o->n;
			}
		}
		$metrics = array(
			'bytes' => $size,
			'top'   => wp_list_pluck( $top, 's', 'n' ),
		);
		$text    = size_format( $size, 1 ) . ' autoloaded. Largest: ' . self::sample( $names );
		if ( $size <= Env::threshold( 'autoload_warning', MB_IN_BYTES ) ) {
			return $this->pass( $text, $metrics );
		}
		return $this->issue(
			$size > Env::threshold( 'autoload_critical', 3 * MB_IN_BYTES ) ? 'critical' : 'warning',
			$text,
			array(
				'subject' => 'wp_options',
				'metrics' => $metrics,
				'fix'     => $big ? FixPlan::bounded( 'disable_autoload', array( 'options' => array_slice( $big, 0, 10 ) ), 'needs_review' ) : null,
			)
		);
	}
}
