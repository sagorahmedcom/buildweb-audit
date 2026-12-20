<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

/** Writes one option from a fixed whitelist. */
final class SetOption extends Strategy {
	const ID = 'set_option';

	/** Map of option => allowed values; null means a published page ID. */
	const ALLOWED = array(
		'blog_public'                 => array( '0', '1' ),
		'wp_attachment_pages_enabled' => array( '0' ),
		'wp_page_for_privacy_policy'  => null,
	);

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'name'  => array(
					'type' => 'string',
					'enum' => array_keys( self::ALLOWED ),
				),
				'value' => array( 'type' => 'string' ),
			),
			'required'             => array( 'name', 'value' ),
			'additionalProperties' => false,
		);
	}

	private function check( array $params ) {
		$allowed = self::ALLOWED[ $params['name'] ] ?? array();
		$valid   = null === $allowed
			? 'publish' === get_post_status( (int) $params['value'] ) && 'page' === get_post_type( (int) $params['value'] )
			: in_array( $params['value'], $allowed, true );
		return $valid ? true : new \WP_Error( 'bwa_bad_value', 'That value is not allowed for this option.' );
	}

	public function preview( array $params ) {
		$ok = $this->check( $params );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		return array(
			'summary' => sprintf( 'Set option %1$s to %2$s.', $params['name'], $params['value'] ),
			'before'  => array( $params['name'] => get_option( $params['name'], null ) ),
			'after'   => array( $params['name'] => $params['value'] ),
		);
	}

	public function snapshot( array $params ) {
		$value = get_option( $params['name'], null );
		return array(
			'name'    => $params['name'],
			'existed' => null !== $value,
			'value'   => $value,
		);
	}

	public function apply( array $params ) {
		$ok = $this->check( $params );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		update_option( $params['name'], $params['value'] );
		return array( $params['name'] => $params['value'] );
	}

	public function undo( array $payload ) {
		if ( ! isset( self::ALLOWED[ $payload['name'] ] ) && ! array_key_exists( $payload['name'], self::ALLOWED ) ) {
			return new \WP_Error( 'bwa_bad_value', 'Option not allowed.' );
		}
		if ( $payload['existed'] ) {
			update_option( $payload['name'], $payload['value'] );
		} else {
			delete_option( $payload['name'] );
		}
		return true;
	}
}
