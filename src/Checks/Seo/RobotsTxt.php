<?php
namespace BuildWeb\Audit\Checks\Seo;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class RobotsTxt extends AbstractCheck {
	const ID       = 'seo.robots_txt';
	const TITLE    = 'robots.txt';
	const WEIGHT   = 5;
	const REQUIRES = array( 'page' );
	const WHY      = 'A wrong robots.txt can block the whole site from search engines.';
	const ADVICE   = 'Remove "Disallow: /" and make sure /robots.txt answers.';
	public function run( Context $ctx ): CheckResult {
		$res = $ctx->fetcher->get( home_url( '/robots.txt' ) );
		if ( 200 !== $res['code'] ) {
			return $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
		}
		if ( preg_match( '/User-agent:\s*\*\s*(?:\r?\n(?!User-agent)[^\r\n]*)*?\r?\nDisallow:\s*\/\s*(?:\r?\n|$)/i', $res['body'] ) && ! Env::is_non_production( $ctx ) ) {
			return $this->issue( 'critical', 'robots.txt blocks every crawler from the whole site.' );
		}
		return $this->pass( 'Does not block the site.' );
	}
}
