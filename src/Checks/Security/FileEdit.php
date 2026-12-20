<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class FileEdit extends AbstractCheck {
	const ID     = 'security.file_edit';
	const TITLE  = 'Dashboard file editor';
	const WEIGHT = 5;
	const WHY    = 'With the editor on, a stolen admin session can run code.';
	const ADVICE = 'Add define( \'DISALLOW_FILE_EDIT\', true ); to wp-config.php.';
	public function run( Context $ctx ): CheckResult {
		return ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) ? $this->pass( 'Disabled.' ) : $this->issue( 'warning', 'DISALLOW_FILE_EDIT is not set.' );
	}
}
