<?php
namespace BuildWeb\Audit\Abilities;

defined( 'ABSPATH' ) || exit;

/** The same operations under buildweb-audit/v1, for sites older than 6.9. */
final class Rest {
	public static function boot() {
		add_action( 'rest_api_init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		foreach ( Operations::all() as $name => $op ) {
			register_rest_route(
				'buildweb-audit/v1',
				'/' . $name,
				array(
					'methods'             => $op['readonly'] ? 'GET' : 'POST',
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
					'callback'            => static function ( \WP_REST_Request $request ) use ( $name, $op ) {
						$input = $op['readonly'] ? $request->get_query_params() : (array) $request->get_json_params() + $request->get_body_params();
						unset( $input['_locale'], $input['rest_route'], $input['_wpnonce'] );
						$schema = $op['schema'];
						$valid  = rest_validate_value_from_schema( $input, $schema, 'input' );
						if ( is_wp_error( $valid ) ) {
							$valid->add_data( array( 'status' => 400 ) );
							return $valid;
						}
						return Operations::run( $name, rest_sanitize_value_from_schema( $input, $schema ), 'rest' );
					},
				)
			);
		}
	}
}
