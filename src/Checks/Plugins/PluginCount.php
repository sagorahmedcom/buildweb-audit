<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PluginCount extends AbstractCheck {
	const ID     = 'plugins.count';
	const TITLE  = 'Plugin count';
	const WEIGHT = 4;
	const WHY    = 'Each plugin adds code to load, update and secure.';
	const ADVICE = 'Remove plugins that duplicate features or are barely used.';
	public function run( Context $ctx ): CheckResult {
		$limits = Env::threshold(
			'plugin_count',
			array(
				'brochure'   => 20,
				'blog'       => 25,
				'shop'       => 40,
				'membership' => 40,
				'complex'    => 45,
			)
		);
		$n      = count( $ctx->active_plugins );
		$text   = "$n active plugins on a {$ctx->site_type} site.";
		return $n > $limits[ $ctx->site_type ] ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
