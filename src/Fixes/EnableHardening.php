<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

final class EnableHardening extends Strategy {
	const ID = 'enable_hardening';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'toggle' => array(
					'type' => 'string',
					'enum' => Hardening::TOGGLES,
				),
			),
			'required'             => array( 'toggle' ),
			'additionalProperties' => false,
		);
	}

	public function preview( array $params ) {
		$on = Hardening::enabled();
		return array(
			'summary' => 'Turn on the BuildWeb Audit protection: ' . $params['toggle'],
			'before'  => $on,
			'after'   => array_values( array_unique( array_merge( $on, array( $params['toggle'] ) ) ) ),
		);
	}

	public function snapshot( array $params ) {
		return array( 'toggles' => Hardening::enabled() );
	}

	public function apply( array $params ) {
		$next = $this->preview( $params )['after'];
		update_option( Hardening::OPTION, $next );
		return $next;
	}

	public function undo( array $payload ) {
		update_option( Hardening::OPTION, $payload['toggles'] );
		return true;
	}
}
