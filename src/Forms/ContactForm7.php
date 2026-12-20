<?php
namespace BuildWeb\Audit\Forms;

defined( 'ABSPATH' ) || exit;

final class ContactForm7 implements Adapter {
	public function slug() {
		return 'contact-form-7';
	}

	public function active() {
		return class_exists( 'WPCF7_ContactForm' );
	}

	public function version() {
		return defined( 'WPCF7_VERSION' ) ? WPCF7_VERSION : '';
	}

	public function forms() {
		$out = array();
		foreach ( \WPCF7_ContactForm::find() as $form ) {
			$mail = $form->prop( 'mail' );
			$body = (string) $form->prop( 'form' );
			if ( ! is_array( $mail ) ) {
				return null;
			}
			$entries = null;
			if ( class_exists( 'Flamingo_Inbound_Message' ) ) {
				$entries = count(
					get_posts(
						array(
							'post_type'   => 'flamingo_inbound',
							'fields'      => 'ids',
							'numberposts' => 100,
							'date_query'  => array( array( 'after' => '30 days ago' ) ),
							'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery
								array(
									'taxonomy' => 'flamingo_inbound_channel',
									'field'    => 'slug',
									'terms'    => $form->name(),
								),
							),
						)
					)
				);
			}
			$recaptcha = class_exists( 'WPCF7_RECAPTCHA' ) && \WPCF7_RECAPTCHA::get_instance()->is_active();
			$out[]     = array(
				'id'           => (int) $form->id(),
				'title'        => $form->title(),
				'recipients'   => array( (string) ( $mail['recipient'] ?? '' ) ),
				'from'         => (string) ( $mail['sender'] ?? '' ),
				'spam'         => $recaptcha || (bool) preg_match( '/\[(recaptcha|turnstile|quiz|honeypot|captchac)/', $body ),
				'confirmation' => true,
				'stores'       => class_exists( 'Flamingo_Inbound_Message' ),
				'entries'      => $entries,
				'consent'      => false !== strpos( $body, '[acceptance' ),
			);
		}
		return $out;
	}
}
