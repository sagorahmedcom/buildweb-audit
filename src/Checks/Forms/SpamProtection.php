<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class SpamProtection extends FormCheck {
	const ID     = 'forms.spam_protection';
	const TITLE  = 'Form spam protection';
	const WEIGHT = 5;
	const WHY    = 'Unprotected forms fill the inbox with spam and damage mail reputation.';
	const ADVICE = 'Add a honeypot or captcha field.';
	protected function inspect( array $form, Context $ctx ) {
		if ( null === $form['spam'] ) {
			return null;
		}
		return $form['spam'] ? false : array( 'warning', 'no honeypot, captcha or token' );
	}
}
