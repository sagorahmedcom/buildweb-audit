<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Abandoned extends AbstractCheck {
	const ID     = 'plugins.abandoned';
	const TITLE  = 'Abandoned plugins';
	const WEIGHT = 8;
	const COST   = 'heavy';
	const WHY    = 'Unmaintained plugins stop receiving security fixes.';
	const ADVICE = 'Find a maintained replacement.';
	public function run( Context $ctx ): CheckResult {
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		$out    = array();
		$looked = 0;
		foreach ( array_slice( $ctx->active_slugs(), 0, 60 ) as $slug ) {
			$info = plugins_api(
				'plugin_information',
				array(
					'slug'   => $slug,
					'fields' => array( 'sections' => false ),
				)
			);
			if ( is_wp_error( $info ) || empty( $info->last_updated ) ) {
				continue; // Not on wordpress.org, or unreachable: unknown, not a finding.
			}
			++$looked;
			$age    = time() - strtotime( $info->last_updated );
			$behind = $info->tested ? (int) floor( ( (float) $ctx->wp_version - (float) $info->tested ) * 10 ) : 0;
			// Three major versions is 0.3 on the WordPress version number.
			if ( $age > 2 * YEAR_IN_SECONDS || $behind > 3 ) {
				$out[] = $this->finding( 'warning', sprintf( '%s: last release %s, tested up to %s.', $slug, gmdate( 'Y-m-d', strtotime( $info->last_updated ) ), $info->tested ), array( 'subject' => $slug ) );
			}
		}
		return $looked ? $this->result( $out, "$looked directory plugins are maintained." ) : $this->skip( 'no plugin could be looked up on wordpress.org' );
	}
}
