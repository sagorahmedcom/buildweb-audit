<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ReadmeFiles extends AbstractCheck {
	const ID       = 'security.readme_files';
	const TITLE    = 'readme.html and license.txt';
	const WEIGHT   = 2;
	const REQUIRES = array( 'page' );
	const WHY      = 'These files identify the software and version.';
	const ADVICE   = 'Block or delete readme.html and license.txt; core updates restore them, so a server rule is better.';
	public function run( Context $ctx ): CheckResult {
		$open = array();
		foreach ( array( 'readme.html', 'license.txt' ) as $file ) {
			if ( 200 === $ctx->fetcher->get( site_url( $file ) )['code'] ) {
				$open[] = $file;
			}
		}
		return $open ? $this->issue( 'notice', 'Public: ' . implode( ', ', $open ) ) : $this->pass( 'Not public.' );
	}
}
