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
		add_menu_page( 'BuildWeb Audit', 'BuildWeb Audit' . $bubble, 'manage_options', 'bwa', array( $views, 'dashboard' ), 'dashicons-shield', 76 );
		$subs = array(
			'bwa'           => array( __( 'Dashboard', 'buildweb-audit' ), 'dashboard' ),
			'bwa-report'    => array( __( 'Report', 'buildweb-audit' ), 'report' ),
			'bwa-approvals' => array( __( 'Approvals', 'buildweb-audit' ), 'approvals' ),
			'bwa-history'   => array( __( 'History', 'buildweb-audit' ), 'history' ),
			'bwa-settings'  => array( __( 'Settings', 'buildweb-audit' ), 'settings' ),
		);
		foreach ( $subs as $slug => $s ) {
			add_submenu_page( 'bwa', $s[0], $s[0] . ( 'bwa-approvals' === $slug ? $bubble : '' ), 'manage_options', $slug, array( $views, $s[1] ) );
		}
	}

	public function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $page, self::PAGES, true ) ) {
			return;
		}
		wp_enqueue_style( 'bwa-admin', plugins_url( 'assets/admin.css', BWA_FILE ), array(), BWA_VERSION );
		wp_enqueue_script( 'bwa-admin', plugins_url( 'assets/admin.js', BWA_FILE ), array(), BWA_VERSION, true );
		wp_localize_script(
			'bwa-admin',
			'bwaAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'bwa_run' ),
				'report'  => admin_url( 'admin.php?page=bwa-report' ),
				'failed'  => __( 'The audit stopped. Reload the page and try again.', 'buildweb-audit' ),
				'copied'  => __( 'Copied', 'buildweb-audit' ),
			)
		);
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
