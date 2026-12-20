<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class DatabaseVersion extends AbstractCheck {
	const ID     = 'env.db_version';
	const TITLE  = 'Database server version';
	const WEIGHT = 5;
	const WHY    = 'Old MySQL and MariaDB versions are unsupported and slower.';
	const ADVICE = 'Ask the host to move to MySQL 8.0+ or MariaDB 10.11+.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		if ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE ) {
			return $this->skip( 'the site uses SQLite' );
		}
		$info    = (string) $wpdb->db_server_info();
		$maria   = false !== stripos( $info, 'mariadb' );
		$version = preg_match( '/(\d+\.\d+\.\d+)(?=-MariaDB)/i', $info, $m ) ? $m[1] : $wpdb->db_version();
		$old     = version_compare( $version, $maria ? '10.6' : '8.0', '<' );
		$text    = ( $maria ? 'MariaDB ' : 'MySQL ' ) . $version;
		return $old ? $this->issue( 'warning', $text ) : $this->pass( $text );
	}
}
