<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Consent extends FormCheck {
	const ID     = 'forms.consent';
	const TITLE  = 'Consent field';
	const WEIGHT = 3;
	const WHY    = 'With a privacy policy in place, forms collecting personal data should ask for consent.';
	const ADVICE = 'Add an acceptance checkbox linking to the privacy policy.';
	protected function inspect( array $form, Context $ctx ) {
		if ( null === $form['consent'] || ! get_privacy_policy_url() ) {
			return null;
		}
		return $form['consent'] ? false : array( 'notice', 'no consent field' );
	}
}
