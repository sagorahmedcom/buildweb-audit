<?php
namespace BuildWeb\Audit\Forms;

defined( 'ABSPATH' ) || exit;

final class Forms {
	/** @return array forms (with key), unsupported (slug => version). */
	public static function collect() {
		$out      = array(
			'forms'       => array(),
			'unsupported' => array(),
		);
		$adapters = apply_filters( 'bwa_form_adapters', array( new GravityForms(), new ElementorForms(), new ContactForm7() ) );
		foreach ( $adapters as $adapter ) {
			if ( ! $adapter->active() ) {
				continue;
			}
			try {
				$forms = $adapter->forms();
			} catch ( \Throwable $e ) {
				$forms = null;
			}
			if ( null === $forms ) {
				$out['unsupported'][ $adapter->slug() ] = (string) $adapter->version();
				continue;
			}
			foreach ( $forms as $form ) {
				$form['key']    = $adapter->slug() . '#' . $form['id'];
				$out['forms'][] = $form;
			}
		}
		return $out;
	}

	/** Form plugins that are detected but not inspected yet. */
	public static function detected_only() {
		global $shortcode_tags;
		$found = array();
		if ( defined( 'WPFORMS_VERSION' ) ) {
			$found[] = 'WPForms';
		}
		if ( defined( 'FLUENTFORM_VERSION' ) ) {
			$found[] = 'Fluent Forms';
		}
		if ( class_exists( 'Ninja_Forms' ) ) {
			$found[] = 'Ninja Forms';
		}
		if ( preg_grep( '/hostinger.*contact/i', array_keys( (array) $shortcode_tags ) ) ) {
			$found[] = 'Hostinger contact form';
		}
		return $found;
	}
}
