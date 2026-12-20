<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Confirmation extends FormCheck {
	const ID     = 'forms.confirmation';
	const TITLE  = 'Form confirmation';
	const WEIGHT = 4;
	const WHY    = 'Without a success message visitors submit twice or think it failed.';
	const ADVICE = 'Add a success message or redirect.';
	protected function inspect( array $form, Context $ctx ) {
		if ( null === $form['confirmation'] ) {
			return null;
		}
		return $form['confirmation'] ? false : array( 'warning', 'no confirmation configured' );
	}
}
