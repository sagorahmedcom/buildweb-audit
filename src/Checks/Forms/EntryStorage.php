<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class EntryStorage extends FormCheck {
	const ID     = 'forms.entry_storage';
	const TITLE  = 'Entries stored';
	const WEIGHT = 7;
	const WHY    = 'If mail fails and entries are not stored, the enquiry is gone.';
	const ADVICE = 'Enable entry storage (Elementor: Collect Submissions; CF7: install Flamingo).';
	protected function inspect( array $form, Context $ctx ) {
		if ( null === $form['stores'] ) {
			return null;
		}
		return $form['stores'] ? false : array( 'warning', 'submissions are not stored' );
	}
}
