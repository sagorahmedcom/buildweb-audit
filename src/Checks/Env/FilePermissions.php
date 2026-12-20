<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class FilePermissions extends AbstractCheck {
	const ID     = 'env.file_permissions';
	const TITLE  = 'File permissions';
	const WEIGHT = 6;
	const WHY    = 'World-writable files let other accounts on the server change your site.';
	const ADVICE = 'Set wp-config.php to 640 or 600 and wp-content to 755.';
	public function run( Context $ctx ): CheckResult {
		$config = file_exists( ABSPATH . 'wp-config.php' ) ? ABSPATH . 'wp-config.php' : dirname( ABSPATH ) . '/wp-config.php';
		$bad    = array();
		foreach ( array( $config, WP_CONTENT_DIR ) as $path ) {
			$perms = file_exists( $path ) ? fileperms( $path ) : 0;
			if ( $perms & 0002 ) {
				$bad[] = basename( $path ) . ' is world-writable (' . decoct( $perms & 0777 ) . ')';
			}
		}
		return $bad ? $this->issue( 'critical', implode( '; ', $bad ) ) : $this->pass( 'Not world-writable.' );
	}
}
