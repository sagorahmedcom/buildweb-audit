<?php
namespace BuildWeb\Audit\Checks\Privacy;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class PrivacyHandlers extends AbstractCheck {
	const ID     = 'privacy.data_handlers';
	const TITLE  = 'Export and erase handlers';
	const WEIGHT = 4;
	const WHY    = 'People may ask for their data or its deletion; plugins holding data should take part.';
	const ADVICE = 'Document how to export and erase data for the listed plugins, or choose ones that support it.';
	public function run( Context $ctx ): CheckResult {
		$exporters = array_keys( (array) apply_filters( 'wp_privacy_personal_data_exporters', array() ) ); // phpcs:ignore
		$holders   = array_intersect( $ctx->active_slugs(), array( 'gravityforms', 'wpforms-lite', 'fluentform', 'ninja-forms', 'flamingo', 'woocommerce', 'memberpress', 'learndash' ) );
		$missing   = array();
		foreach ( $holders as $slug ) {
			$stem = strtok( str_replace( '-lite', '', $slug ), '-' );
			if ( ! preg_grep( '/' . preg_quote( $stem, '/' ) . '|' . preg_quote( substr( $stem, 0, 5 ), '/' ) . '/i', $exporters ) ) {
				$missing[] = $slug;
			}
		}
		return $missing ? $this->issue( 'notice', 'No exporter seen for: ' . implode( ', ', $missing ) ) : $this->pass( 'Data-holding plugins register handlers.' );
	}
}
