<?php
namespace BuildWeb\Audit\Checks\Privacy;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\PageCheck;
use BuildWeb\Audit\Core\Page;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AnalyticsConsent extends PageCheck {
	const ID     = 'privacy.analytics_before_consent';
	const TITLE  = 'Analytics before consent';
	const WEIGHT = 6;
	const WHY    = 'Loading analytics before the visitor agrees breaks consent rules in many countries.';
	const ADVICE = 'Gate analytics behind the consent tool or use consent mode.';
	protected function inspect( Page $page, Context $ctx ) {
		// A consent tool rewrites the script type until consent is given.
		$live = $page->count( '//script[(contains(@src,"googletagmanager.com") or contains(@src,"google-analytics.com") or contains(@src,"connect.facebook.net")) and (not(@type) or @type="text/javascript")]' );
		return ( $live && false === strpos( $page->body, "'consent', 'default'" ) ) ? 'analytics script runs on first load' : null;
	}
}
