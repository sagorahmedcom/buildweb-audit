<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class VersionDisclosure extends PageCheck {
	const ID     = 'security.version_disclosure';
	const TITLE  = 'WordPress version disclosed';
	const WEIGHT = 2;
	const STATUS = 'notice';
	const WHY    = 'The version number helps attackers choose exploits.';
	protected function inspect( Page $page, Context $ctx ) {
		return $page->count( '//meta[@name="generator" and starts-with(@content,"WordPress ")]' ) ? 'generator tag' : null;
	}
	protected function fix_plan() {
		return FixPlan::bounded( 'enable_hardening', array( 'toggle' => 'hide_version' ) );
	}
}
