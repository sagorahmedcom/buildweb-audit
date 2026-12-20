<?php
namespace BuildWeb\Audit\Checks\Plugins;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class Theme extends AbstractCheck {
	const ID     = 'plugins.theme';
	const TITLE  = 'Theme setup';
	const WEIGHT = 5;
	const WHY    = 'Edits to a third-party theme are lost on update, and outdated themes carry risk.';
	public function run( Context $ctx ): CheckResult {
		$out     = array();
		$theme   = $ctx->theme;
		$updates = get_site_transient( 'update_themes' );
		if ( isset( $updates->response[ $theme->get_template() ] ) ) {
			$out[] = $this->finding(
				'warning',
				'An update is available for ' . $theme->get_template(),
				array(
					'key' => 'update',
					'fix' => FixPlan::brief( 'Update the theme after a backup.' ),
				)
			);
		}
		$third_party = (bool) $theme->parent() ? false : (bool) $theme->get( 'ThemeURI' ) && false === stripos( (string) $theme->get( 'Author' ), 'WordPress team' );
		if ( $third_party ) {
			$out[] = $this->finding(
				'notice',
				'No child theme: ' . $theme->get( 'Name' ) . ' would lose any direct edits on update.',
				array(
					'key' => 'child',
					'fix' => FixPlan::brief( 'Create a child theme and move customisations into it.' ),
				)
			);
		}
		// Files changed well after the theme was installed suggest direct edits.
		$parent    = $theme->parent() ? $theme->parent() : $theme;
		$dir       = $parent->get_stylesheet_directory();
		$style     = @filemtime( $dir . '/style.css' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$functions = @filemtime( $dir . '/functions.php' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( $theme->parent() && $style && $functions && $functions > $style + DAY_IN_SECONDS ) {
			$out[] = $this->finding(
				'notice',
				'functions.php of the parent theme changed after installation (low confidence).',
				array(
					'key' => 'edited',
					'fix' => FixPlan::brief( 'Compare the parent theme with a clean copy and move edits into the child theme.' ),
				)
			);
		}
		$tags = (string) file_get_contents( $dir . '/style.css' ); // phpcs:ignore
		if ( preg_match( '/Requires Plugins:\s*(.+)/i', $tags, $m ) ) {
			foreach ( array_map( 'trim', explode( ',', $m[1] ) ) as $slug ) {
				if ( $slug && ! $ctx->has_plugin( $slug ) ) {
					$out[] = $this->finding(
						'warning',
						"The theme requires the inactive plugin $slug.",
						array(
							'key' => 'requires-' . $slug,
							'fix' => FixPlan::brief( "Activate $slug or change theme." ),
						)
					);
				}
			}
		}
		return $this->result( $out, $theme->get( 'Name' ) . ' looks fine.' );
	}
}
