<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class LoginLimit extends AbstractCheck {
	const ID     = 'security.login_limit';
	const TITLE  = 'Login attempt limiting';
	const WEIGHT = 7;
	const WHY    = 'Without a limit, passwords can be guessed indefinitely.';
	const ADVICE = 'Add a login limiting plugin or enable the host or firewall rule.';
	public function run( Context $ctx ): CheckResult {
		$found = array_intersect( $ctx->active_slugs(), array( 'limit-login-attempts-reloaded', 'wordfence', 'better-wp-security', 'all-in-one-wp-security-and-firewall', 'loginizer', 'wp-limit-login-attempts', 'sucuri-scanner', 'wp-fail2ban', 'litespeed-cache' ) );
		return $found ? $this->pass( implode( ', ', $found ) ) : $this->issue( 'warning', 'No known login limiter active (a server rule would not be visible).' );
	}
}
