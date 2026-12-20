<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Extensions extends AbstractCheck {
	const ID     = 'env.extensions';
	const TITLE  = 'PHP extensions';
	const WEIGHT = 5;
	const WHY    = 'WordPress and many plugins need these for images, translations and remote requests.';
	const ADVICE = 'Enable the missing extensions in the hosting PHP settings.';
	public function run( Context $ctx ): CheckResult {
		$missing = array_values(
			array_filter(
				array( 'intl', 'curl', 'mbstring', 'zip' ),
				static function ( $e ) {
					return ! extension_loaded( $e );
				}
			)
		);
		if ( ! extension_loaded( 'imagick' ) && ! extension_loaded( 'gd' ) ) {
			$missing[] = 'imagick or gd';
		}
		return $missing ? $this->issue( 'warning', 'Missing: ' . implode( ', ', $missing ) ) : $this->pass( 'All expected extensions are loaded.' );
	}
}
