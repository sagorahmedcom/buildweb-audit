<?php
namespace BuildWeb\Audit\Checks\Vitals;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Desktop extends Mobile {
	const ID       = 'vitals.desktop';
	const TITLE    = 'Core Web Vitals (desktop)';
	const WEIGHT   = 6;
	const STRATEGY = 'desktop';
}
