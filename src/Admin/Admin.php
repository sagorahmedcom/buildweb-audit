<?php
namespace BuildWeb\Audit\Admin;

use BuildWeb\Audit\Data\Approvals;

defined( 'ABSPATH' ) || exit;

final class Admin {
	const PAGES = array( 'bwa', 'bwa-report', 'bwa-approvals', 'bwa-history', 'bwa-settings' );

	public function init() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 90 );
		( new Actions() )->init();
	}

	public function menu() {
		$views   = new Views();
		$pending = Approvals::count_pending();
		$bubble  = $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '';
		add_menu_page( 'BuildWeb Audit', 'BuildWeb Audit' . $bubble, 'manage_options', 'bwa', array( $views, 'render' ), 'dashicons-shield', 76 );
		$subs = array(
			'bwa'           => __( 'Overview', 'buildweb-audit' ),
			'bwa-report'    => __( 'Issues', 'buildweb-audit' ),
			'bwa-approvals' => __( 'Approvals', 'buildweb-audit' ),
			'bwa-history'   => __( 'History', 'buildweb-audit' ),
			'bwa-settings'  => __( 'Settings', 'buildweb-audit' ),
		);
		foreach ( $subs as $slug => $s ) {
			add_submenu_page( 'bwa', $s, $s . ( 'bwa-approvals' === $slug ? $bubble : '' ), 'manage_options', $slug, array( $views, 'render' ) );
		}
	}

	public function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $page, self::PAGES, true ) ) {
			return;
		}
		$asset = require dirname( BWA_FILE ) . '/build/index.asset.php';
		wp_enqueue_style( 'bwa-admin', plugins_url( 'assets/admin.css', BWA_FILE ), array(), BWA_VERSION );
		wp_enqueue_script( 'bwa-admin', plugins_url( 'build/index.js', BWA_FILE ), $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( 'bwa-admin', 'buildweb-audit' );
		wp_add_inline_script( 'bwa-admin', 'window.bwaData = ' . wp_json_encode( Data::for_page( $page ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	public function admin_bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$pending = Approvals::count_pending();
		if ( $pending ) {
			$bar->add_node(
				array(
					'id'    => 'bwa-pending',
					/* translators: %d: number of approvals. */
					'title' => esc_html( sprintf( _n( '%d fix awaiting approval', '%d fixes awaiting approval', $pending, 'buildweb-audit' ), $pending ) ),
					'href'  => admin_url( 'admin.php?page=bwa-approvals' ),
				)
			);
		}
	}
}
