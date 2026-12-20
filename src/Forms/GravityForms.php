<?php
namespace BuildWeb\Audit\Forms;

defined( 'ABSPATH' ) || exit;

final class GravityForms implements Adapter {
	public function slug() {
		return 'gravityforms';
	}

	public function active() {
		return class_exists( 'GFAPI' );
	}

	public function version() {
		return class_exists( 'GFForms' ) ? \GFForms::$version : '';
	}

	public function forms() {
		$out = array();
		foreach ( \GFAPI::get_forms() as $form ) {
			if ( ! isset( $form['id'], $form['fields'] ) ) {
				return null;
			}
			$to   = array();
			$from = '';
			foreach ( (array) ( $form['notifications'] ?? array() ) as $n ) {
				if ( isset( $n['isActive'] ) && ! $n['isActive'] ) {
					continue;
				}
				// Field or routing recipients are resolved per entry, so only count that one exists.
				$to[] = ( 'email' === ( $n['toType'] ?? 'email' ) ) ? (string) ( $n['to'] ?? '' ) : '{dynamic}';
				$from = $from ? $from : (string) ( $n['from'] ?? '' );
			}
			$types = array();
			foreach ( $form['fields'] as $field ) {
				$types[] = is_object( $field ) ? $field->type : ( $field['type'] ?? '' );
			}
			$out[] = array(
				'id'           => (int) $form['id'],
				'title'        => (string) $form['title'],
				'recipients'   => $to,
				'from'         => $from,
				'spam'         => ! empty( $form['enableHoneypot'] ) || in_array( 'captcha', $types, true ),
				'confirmation' => ! empty( $form['confirmations'] ),
				'stores'       => true,
				'entries'      => (int) \GFAPI::count_entries( $form['id'], array( 'start_date' => gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS ) ) ),
				'consent'      => in_array( 'consent', $types, true ),
			);
		}
		return $out;
	}
}
