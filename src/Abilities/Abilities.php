<?php
namespace BuildWeb\Audit\Abilities;

defined( 'ABSPATH' ) || exit;

/** Registers only when the Abilities API exists (WordPress 6.9+). */
final class Abilities {
	public static function boot() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	public static function category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				'buildweb-audit',
				array(
					'label'       => __( 'BuildWeb Audit', 'buildweb-audit' ),
					'description' => __( 'Audit this site and apply approved fixes.', 'buildweb-audit' ),
				)
			);
		}
	}

	public static function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( Operations::all() as $name => $op ) {
			wp_register_ability(
				'buildweb-audit/' . $name,
				array(
					'label'               => ucfirst( str_replace( '-', ' ', $name ) ),
					'description'         => $op['description'],
					'category'            => 'buildweb-audit',
					'input_schema'        => $op['schema'],
					'output_schema'       => array( 'type' => 'object' ),
					'execute_callback'    => static function ( $input = array() ) use ( $name ) {
						return Operations::run( $name, $input, 'ability' );
					},
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'mcp'          => array( 'public' => true ),
						'annotations'  => array(
							'readonly'    => $op['readonly'],
							'destructive' => $op['destructive'],
						),
					),
				)
			);
		}
	}
}
