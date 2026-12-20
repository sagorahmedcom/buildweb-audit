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

class CookieNotice extends PageCheck {
	const ID     = 'privacy.cookie_notice';
	const TITLE  = 'Cookie notice with trackers';
	const WEIGHT = 5;
	const WHY    = 'Trackers generally need consent.';
	const ADVICE = 'Install a consent tool and block trackers until consent.';
	protected function inspect( Page $page, Context $ctx ) {
		$trackers = preg_grep( '/google-analytics|googletagmanager|facebook\.net|hotjar|clarity\.ms|doubleclick|tiktok/', $page->external_hosts() );
		return ( $trackers && ! preg_match( '/cookie(yes|bot|law|-notice|-consent|_notice)|complianz|cmplz|iubenda|onetrust|consent-banner/i', $page->body ) ) ? 'trackers from ' . implode( ', ', $trackers ) : null;
	}
}
