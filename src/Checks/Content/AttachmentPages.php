<?php
namespace BuildWeb\Audit\Checks\Content;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AttachmentPages extends AbstractCheck {
	const ID     = 'content.attachment_pages';
	const TITLE  = 'Attachment pages';
	const WEIGHT = 3;
	const WHY    = 'A page per uploaded file creates many thin, indexable pages.';
	public function run( Context $ctx ): CheckResult {
		if ( '1' !== (string) get_option( 'wp_attachment_pages_enabled' ) ) {
			return $this->pass( 'Disabled.' );
		}
		return $this->issue(
			'warning',
			'Attachment pages are enabled.',
			array(
				'fix' => FixPlan::bounded(
					'set_option',
					array(
						'name'  => 'wp_attachment_pages_enabled',
						'value' => '0',
					)
				),
			)
		);
	}
}
