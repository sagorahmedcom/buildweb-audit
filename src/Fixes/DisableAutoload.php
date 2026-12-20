<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class DisableAutoload extends Strategy {
	const ID   = 'disable_autoload';
	const RISK = 'needs_review';

	/** Core options that must keep autoloading. */
	const PROTECTED_OPTIONS = array( 'siteurl', 'home', 'active_plugins', 'template', 'stylesheet', 'rewrite_rules', 'cron', 'wp_user_roles', 'widget_block', 'sidebars_widgets' );

	public static function autoload_values() {
		return array( 'yes', 'on', 'auto-on', 'auto' );
	}

	public function schema() {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'options' => array(
					'type'     => 'array',
					'items'    => array( 'type' => 'string' ),
					'minItems' => 1,
					'maxItems' => 20,
				),
			),
			'required'             => array( 'options' ),
			'additionalProperties' => false,
		);
	}

	private function current( array $params ) {
		global $wpdb;
		$out = array();
		foreach ( $params['options'] as $name ) {
			if ( in_array( $name, self::PROTECTED_OPTIONS, true ) || 0 === strpos( $name, 'bwa_' ) ) {
				continue;
			}
			$value = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $name ) );
			if ( null !== $value ) {
				$out[ $name ] = $value;
			}
		}
		return $out;
	}

	private function write( array $values ) {
		global $wpdb;
		foreach ( $values as $name => $autoload ) {
			$wpdb->update( $wpdb->options, array( 'autoload' => $autoload ), array( 'option_name' => $name ) );
			wp_cache_delete( $name, 'options' );
		}
		wp_cache_delete( 'alloptions', 'options' );
	}

	public function preview( array $params ) {
		$current = $this->current( $params );
		return array(
			'summary' => 'Stop autoloading: ' . implode( ', ', array_keys( $current ) ),
			'before'  => $current,
			'after'   => array_fill_keys( array_keys( $current ), 'off' ),
		);
	}

	public function snapshot( array $params ) {
		return array( 'values' => $this->current( $params ) );
	}

	public function apply( array $params ) {
		global $wp_version;
		$off = version_compare( $wp_version, '6.6', '>=' ) ? 'off' : 'no';
		$set = array_fill_keys( array_keys( $this->current( $params ) ), $off );
		$this->write( $set );
		return $set;
	}

	public function undo( array $payload ) {
		$this->write( $payload['values'] );
		return true;
	}
}
