<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class RecipientMissing extends FormCheck {
	const ID     = 'forms.recipient_missing';
	const TITLE  = 'Form recipient';
	const WEIGHT = 10;
	const WHY    = 'A form with no real recipient loses every enquiry.';
	const ADVICE = 'Set the notification recipient to a monitored address.';
	protected function inspect( array $form, Context $ctx ) {
		if ( ! $form['recipients'] ) {
			return array( 'critical', 'no email notification' );
		}
		foreach ( $form['recipients'] as $to ) {
			if ( '' === trim( $to ) ) {
				return array( 'critical', 'recipient is empty' );
			}
			if ( preg_match( '/@(example\.|domain\.com|yourdomain)|^wordpress@|test@test/i', $to ) ) {
				return array( 'critical', "placeholder recipient $to" );
			}
		}
		return false;
	}
}
