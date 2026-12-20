<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

/** A check that looks at each page of the shared sample. */
abstract class PageCheck extends AbstractCheck {
	const REQUIRES = array( 'page' );
	const STATUS   = 'warning';

	/** @return string|null The problem on this page. */
	abstract protected function inspect( Page $page, Context $ctx );

	protected function fix_plan() {
		return null;
	}

	public function run( Context $ctx ): CheckResult {
		$bad   = array();
		$pages = $ctx->pages();
		foreach ( $pages as $url => $res ) {
			$problem = $this->inspect( new Page( $url, $res ), $ctx );
			if ( $problem ) {
				$bad[ wp_make_link_relative( $url ) ] = $problem;
			}
		}
		if ( ! $bad ) {
			return $this->pass( sprintf( 'No problem on %d sampled pages.', count( $pages ) ) );
		}
		$lines = array();
		foreach ( $bad as $path => $problem ) {
			$lines[] = "$path: $problem";
		}
		return $this->issue(
			static::STATUS,
			sprintf( '%1$d of %2$d sampled pages. %3$s', count( $bad ), count( $pages ), self::sample( $lines ) ),
			array(
				'metrics' => array( 'pages' => $bad ),
				'fix'     => $this->fix_plan(),
			)
		);
	}
}
