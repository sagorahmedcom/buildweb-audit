<?php
namespace BuildWeb\Audit\Admin;

use BuildWeb\Audit\Abilities\Operations;
use BuildWeb\Audit\Approvals\Manager;
use BuildWeb\Audit\Core\Runner;
use BuildWeb\Audit\Data\Settings;

defined( 'ABSPATH' ) || exit;

/** Every handler checks the capability and a nonce. */
final class Actions {
	public function init() {
		foreach ( array( 'decide', 'request', 'apply', 'undo', 'snooze', 'settings', 'export' ) as $action ) {
			add_action( 'admin_post_bwa_' . $action, array( $this, $action ) );
		}
		add_action( 'wp_ajax_bwa_run_start', array( $this, 'run_start' ) );
		add_action( 'wp_ajax_bwa_run_step', array( $this, 'run_step' ) );
		add_action( 'wp_ajax_bwa_data', array( $this, 'data' ) );
	}

	private function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'buildweb-audit' ), 403 );
		}
		check_admin_referer( 'bwa_' . $action );
	}

	private function back( $page, $result, $success ) {
		$message = is_wp_error( $result ) ? $result->get_error_message() : $success;
		set_transient( 'bwa_notice_' . get_current_user_id(), array( is_wp_error( $result ) ? 'error' : 'success', $message ), 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	private function post( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/** The only route to an approved state. */
	public function decide() {
		$id = absint( $this->post( 'approval_id' ) );
		$this->guard( 'decide_' . $id );
		$approve = 'approve' === $this->post( 'decision' );
		$result  = ( new Manager() )->decide( $id, $approve );
		$this->back( 'bwa-approvals', $result, $approve ? __( 'Approved.', 'buildweb-audit' ) : __( 'Rejected.', 'buildweb-audit' ) );
	}

	public function request() {
		$this->guard( 'request' );
		$result = ( new Manager() )->request( $this->post( 'finding_id' ), 'ui' );
		$this->back( is_wp_error( $result ) ? 'bwa-report' : 'bwa-approvals', $result, __( 'Preview created. Review it below.', 'buildweb-audit' ) );
	}

	public function apply() {
		$this->guard( 'apply' );
		$result = ( new Manager() )->apply( absint( $this->post( 'approval_id' ) ), 'ui' );
		$this->back( 'bwa-approvals', $result, __( 'Fix applied. You can undo it under History.', 'buildweb-audit' ) );
	}

	public function undo() {
		$this->guard( 'undo' );
		$result = ( new Manager() )->undo( absint( $this->post( 'fix_log_id' ) ), 'ui' );
		$this->back( 'bwa-history', $result, __( 'Fix undone.', 'buildweb-audit' ) );
	}

	public function snooze() {
		$this->guard( 'snooze' );
		$result = Operations::run(
			'snooze-finding',
			array(
				'finding_id' => $this->post( 'finding_id' ),
				'reason'     => $this->post( 'reason' ),
				'until'      => $this->post( 'until' ),
			),
			'ui'
		);
		$this->back( 'bwa-report', $result, __( 'Finding snoozed.', 'buildweb-audit' ) );
	}

	public function settings() {
		$this->guard( 'settings' );
		$in                    = isset( $_POST['bwa'] ) ? (array) wp_unslash( $_POST['bwa'] ) : array(); // phpcs:ignore -- sanitised below.
		$in['disabled_checks'] = preg_split( '/[\s,]+/', (string) ( $in['disabled_checks'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY );
		update_option( 'bwa_settings', Settings::sanitize( $in ), false );
		Settings::sync_schedule();
		$this->back( 'bwa-settings', true, __( 'Settings saved.', 'buildweb-audit' ) );
	}

	public function export() {
		$this->guard( 'export' );
		Export::send( 'json' === $this->post( 'format' ) ? 'json' : 'html' );
	}

	public function run_start() {
		check_ajax_referer( 'bwa_run' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$profile = $this->post( 'profile' );
		$run_id  = ( new Runner() )->start(
			array(
				'profile' => $profile ? $profile : 'full',
				'trigger' => 'manual',
			)
		);
		wp_send_json_success( array( 'run_id' => $run_id ) );
	}

	public function run_step() {
		check_ajax_referer( 'bwa_run' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$progress = ( new Runner() )->step( absint( $this->post( 'run_id' ) ), 8 );
		$progress ? wp_send_json_success( $progress ) : wp_send_json_error( null, 404 );
	}

	/** Refreshes the overview after a run, without a page load. */
	public function data() {
		check_ajax_referer( 'bwa_run' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_send_json_success( Data::for_page( 'bwa' ) );
	}
}
