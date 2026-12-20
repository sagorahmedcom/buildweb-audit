<?php
namespace BuildWeb\Audit\Admin;

defined( 'ABSPATH' ) || exit;

final class Views {

	public static function domain_label( $domain ) {
		$labels = array(
			'env'      => __( 'Environment', 'buildweb-audit' ),
			'db'       => __( 'Database', 'buildweb-audit' ),
			'perf'     => __( 'Performance', 'buildweb-audit' ),
			'vitals'   => __( 'Web Vitals', 'buildweb-audit' ),
			'seo'      => __( 'Search', 'buildweb-audit' ),
			'content'  => __( 'Content', 'buildweb-audit' ),
			'media'    => __( 'Media', 'buildweb-audit' ),
			'forms'    => __( 'Forms', 'buildweb-audit' ),
			'plugins'  => __( 'Plugins and theme', 'buildweb-audit' ),
			'security' => __( 'Security', 'buildweb-audit' ),
			'a11y'     => __( 'Accessibility', 'buildweb-audit' ),
			'privacy'  => __( 'Privacy', 'buildweb-audit' ),
			'ops'      => __( 'Operations', 'buildweb-audit' ),
			'woc'      => __( 'WooCommerce', 'buildweb-audit' ),
		);
		return $labels[ $domain ] ?? $domain;
	}

	/** Every screen is the same React root; the page slug picks what it shows. */
	public function render() {
		echo '<div class="wrap"><h1 class="screen-reader-text">BuildWeb Audit</h1>';
		$key    = 'bwa_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( $notice ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
		}
		echo '<div id="bwa-app" class="bwa-app"><noscript>' . esc_html__( 'This screen needs JavaScript.', 'buildweb-audit' ) . '</noscript></div></div>';
	}
}
