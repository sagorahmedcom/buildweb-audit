<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DirectoryListing extends AbstractCheck {
	const ID       = 'security.directory_listing';
	const TITLE    = 'Directory listing';
	const WEIGHT   = 6;
	const REQUIRES = array( 'page' );
	const WHY      = 'Open directories show every file to anyone.';
	const ADVICE   = 'Add "Options -Indexes" to .htaccess or disable autoindex in the server.';
	public function run( Context $ctx ): CheckResult {
		$uploads = wp_upload_dir();
		$res     = $ctx->fetcher->get( trailingslashit( $uploads['baseurl'] ) );
		if ( 200 === $res['code'] && false !== stripos( $res['body'], '<title>Index of' ) ) {
			return $this->issue( 'warning', 'The uploads folder is listed publicly.' );
		}
		return $res['code'] ? $this->pass( 'Not listed.' ) : $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
	}
}
