<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

final class DeactivatePlugin extends Strategy {
	const ID   = 'deactivate_plugin';
	const RISK = 'needs_review';

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array( 'plugin' => array( 'type' => 'string' ) ),
			'required'             => array( 'plugin' ),
			'additionalProperties' => false,
		);
	}

	private function check( array $params ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$file = $params['plugin'];
		if ( plugin_basename( BWA_FILE ) === $file || ! isset( get_plugins()[ $file ] ) ) {
			return new \WP_Error( 'bwa_bad_plugin', 'That plugin cannot be deactivated by this fix.' );
		}
		return true;
	}

	public function preview( array $params ) {
		$ok = $this->check( $params );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		return array(
			'summary' => 'Deactivate plugin ' . $params['plugin'],
			'before'  => array( 'active' => is_plugin_active( $params['plugin'] ) ),
			'after'   => array( 'active' => false ),
		);
	}

	public function snapshot( array $params ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		return array(
			'plugin' => $params['plugin'],
			'active' => is_plugin_active( $params['plugin'] ),
		);
	}

	public function apply( array $params ) {
		$ok = $this->check( $params );
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}
		deactivate_plugins( $params['plugin'] );
		return array( 'active' => false );
	}

	public function undo( array $payload ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( ! $payload['active'] ) {
			return true;
		}
		$result = activate_plugin( $payload['plugin'] );
		return is_wp_error( $result ) ? $result : true;
	}
}
