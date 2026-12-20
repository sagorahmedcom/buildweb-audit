<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Smtp extends AbstractCheck {
	const ID     = 'forms.smtp';
	const TITLE  = 'Mail delivery';
	const WEIGHT = 8;
	const WHY    = 'Bare wp_mail() on shared hosting is often dropped or marked as spam.';
	const ADVICE = 'Install an SMTP plugin and connect a transactional mail service.';
	public function run( Context $ctx ): CheckResult {
		$known = array( 'wp-mail-smtp', 'fluent-smtp', 'post-smtp', 'easy-wp-smtp', 'wp-mail-bank', 'sureforms-smtp', 'gravitysmtp', 'mailgun', 'sendgrid-email-delivery-simplified', 'site-mailer' );
		$found = array_intersect( $ctx->active_slugs(), $known );
		if ( $found ) {
			return $this->pass( implode( ', ', $found ) );
		}
		return has_action( 'phpmailer_init' ) ? $this->pass( 'Custom mail transport configured.' ) : $this->issue( 'warning', 'No SMTP plugin; mail uses the server default.' );
	}
}
