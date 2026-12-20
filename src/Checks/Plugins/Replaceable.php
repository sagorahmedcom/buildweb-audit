<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Replaceable extends AbstractCheck {
	const ID     = 'plugins.replaceable';
	const TITLE  = 'Plugins that could be replaced';
	const WEIGHT = 3;
	const WHY    = 'A few lines of code can replace some plugins, with less to update and secure.';
	public function run( Context $ctx ): CheckResult {
		$map = \BuildWeb\Audit\Core\Knowledge::replacements();
		$out = array();
		foreach ( $ctx->active_slugs() as $slug ) {
			$r = $map[ $slug ] ?? null;
			if ( ! $r || 'do_not_touch' === $r['risk'] ) {
				continue;
			}
			$brief = sprintf( "Replace %s.\n\nWhat is lost: %s\nEstimated size: %s\n\n%s", $slug, $r['lost'], $r['snippet_lines'] ? $r['snippet_lines'] . ' lines' : 'not a snippet', $r['brief'] );
			$out[] = $this->finding(
				'notice',
				"$slug ({$r['risk']})",
				array(
					'subject' => $slug,
					'fix'     => FixPlan::brief( $brief, $r['risk'] ),
				)
			);
		}
		return $this->result( $out, 'No known replaceable plugin is active.' );
	}
}
