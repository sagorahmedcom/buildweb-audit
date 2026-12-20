<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class CapabilityOverlap extends AbstractCheck {
	const ID     = 'plugins.capability_overlap';
	const TITLE  = 'Overlapping plugins';
	const WEIGHT = 9;
	const WHY    = 'Two plugins doing the same job conflict, double the load and confuse maintenance.';
	const ADVICE = 'Pick one, migrate its settings, then deactivate the other.';
	public function run( Context $ctx ): CheckResult {
		$map = \BuildWeb\Audit\Core\Knowledge::capabilities();
		$by  = array();
		foreach ( $ctx->active_slugs() as $slug ) {
			$primary = $map[ $slug ]['capabilities'][0] ?? null;
			if ( $primary ) {
				$by[ $primary ][] = $slug;
			}
		}
		$out = array();
		foreach ( $by as $cap => $slugs ) {
			if ( count( $slugs ) > 1 ) {
				$out[] = $this->finding(
					'warning',
					"$cap: " . implode( ', ', $slugs ),
					array(
						'subject' => $cap,
						'metrics' => array( 'plugins' => $slugs ),
					)
				);
			}
		}
		return $this->result( $out, 'No overlap among known plugins.' );
	}
}
