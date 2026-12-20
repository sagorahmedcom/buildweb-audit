<?php
namespace BuildWeb\Audit\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;

defined( 'ABSPATH' ) || exit;

abstract class FormCheck extends AbstractCheck {
	/**
	 * @return array|false|null array( status, evidence ) for a problem, false when
	 *                          the form is fine, null when it cannot be told.
	 */
	abstract protected function inspect( array $form, Context $ctx );

	public function run( Context $ctx ): CheckResult {
		$data    = Forms::collect();
		$out     = array();
		$checked = 0;
		foreach ( $data['forms'] as $form ) {
			$r = $this->inspect( $form, $ctx );
			if ( null === $r ) {
				continue;
			}
			++$checked;
			if ( $r ) {
				$out[] = $this->finding( $r[0], $form['title'] . ': ' . $r[1], array( 'subject' => $form['key'] ) );
			}
		}
		if ( ! $checked ) {
			return $this->skip( 'no supported form could answer this' );
		}
		return $this->result( $out, "$checked forms checked." );
	}

	protected static function email( $value ) {
		return preg_match( '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', (string) $value, $m ) ? strtolower( $m[0] ) : '';
	}
}
