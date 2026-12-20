<?php
namespace BuildWeb\Audit\Forms;

use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class ElementorForms implements Adapter {
	public function slug() {
		return 'elementor';
	}

	public function active() {
		return defined( 'ELEMENTOR_PRO_VERSION' );
	}

	public function version() {
		return defined( 'ELEMENTOR_PRO_VERSION' ) ? ELEMENTOR_PRO_VERSION : '';
	}

	public function forms() {
		global $wpdb;
		$rows  = (array) $wpdb->get_results( "SELECT m.post_id, m.meta_value, p.post_title FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_elementor_data' AND p.post_status = 'publish' AND p.post_type <> 'revision' AND m.meta_value LIKE '%\"widgetType\":\"form\"%' LIMIT 200" );
		$out   = array();
		$table = $wpdb->prefix . 'e_submissions';
		$has   = Env::table_exists( $table );
		foreach ( $rows as $row ) {
			$data = json_decode( $row->meta_value, true );
			if ( ! is_array( $data ) ) {
				return null;
			}
			foreach ( self::widgets( $data ) as $w ) {
				$s       = (array) ( $w['settings'] ?? array() );
				$actions = (array) ( $s['submit_actions'] ?? array( 'email' ) );
				$types   = wp_list_pluck( (array) ( $s['form_fields'] ?? array() ), 'field_type' );
				$stores  = in_array( 'save-to-database', $actions, true );
				$entries = null;
				if ( $has && $stores ) {
					$entries = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE element_id = %s AND created_at_gmt > %s", $w['id'], gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ) );
				}
				$out[] = array(
					'id'           => $row->post_id . '-' . $w['id'],
					'title'        => ( $s['form_name'] ?? 'Form' ) . ' on ' . $row->post_title,
					// Unset means Elementor falls back to the admin email.
					'recipients'   => in_array( 'email', $actions, true ) ? array( (string) ( $s['email_to'] ?? get_option( 'admin_email' ) ) ) : array(),
					'from'         => (string) ( $s['email_from'] ?? '' ),
					'spam'         => (bool) array_intersect( $types, array( 'honeypot', 'recaptcha', 'recaptcha_v3', 'turnstile' ) ),
					'confirmation' => true,
					'stores'       => $stores,
					'entries'      => $entries,
					'consent'      => in_array( 'acceptance', $types, true ),
				);
			}
		}
		return $out;
	}

	private static function widgets( array $elements ) {
		$found = array();
		foreach ( $elements as $el ) {
			if ( 'form' === ( $el['widgetType'] ?? '' ) ) {
				$found[] = $el;
			}
			if ( ! empty( $el['elements'] ) ) {
				$found = array_merge( $found, self::widgets( $el['elements'] ) );
			}
		}
		return $found;
	}
}
