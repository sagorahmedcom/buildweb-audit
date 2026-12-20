<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class NoSubmissions extends FormCheck {
	const ID     = 'forms.no_submissions';
	const TITLE  = 'Recent submissions';
	const WEIGHT = 6;
	const WHY    = 'A live form with no submissions for a month is usually broken.';
	const ADVICE = 'Submit a test entry and confirm it arrives.';
	protected function inspect( array $form, Context $ctx ) {
		if ( null === $form['entries'] || 'production' !== $ctx->environment || Env::is_non_production( $ctx ) ) {
			return null;
		}
		return $form['entries'] ? false : array( 'warning', 'no submissions in 30 days' );
	}
}
