<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OptionCount extends AbstractCheck {
	const ID     = 'db.option_count';
	const TITLE  = 'Option count';
	const WEIGHT = 2;
	const WHY    = 'A very large options table usually means leftover plugin data.';
	const ADVICE = 'Review option prefixes left behind by removed plugins.';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$n = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options}" );
		return $n > Env::threshold( 'option_count', 3000 ) ? $this->issue( 'notice', "$n options." ) : $this->pass( "$n options.", array( 'count' => $n ) );
	}
}
