<?php
namespace BuildWeb\Audit\Approvals;

use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Data\Approvals;
use BuildWeb\Audit\Data\FixLog;
use BuildWeb\Audit\Data\Runs;
use BuildWeb\Audit\Fixes\Fixes;

defined( 'ABSPATH' ) || exit;

/** The only place approval state changes. The limit of the guarantee is described in readme.txt. */
final class Manager {

	public static function url() {
		return admin_url( 'admin.php?page=bwa-approvals' );
	}

	private static function denied() {
		return new \WP_Error( 'bwa_forbidden', 'You are not allowed to do that.', array( 'status' => 403 ) );
	}

	private static function hash( $strategy, array $params, array $preview ) {
		return hash( 'sha256', wp_json_encode( array( $strategy, $params, $preview ) ) );
	}

	/** Creates a PENDING approval. Can never create an approved one. */
	public function request( $finding_id, $via ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::denied();
		}
		$finding = Runs::finding( $finding_id );
		if ( ! $finding ) {
			return new \WP_Error( 'bwa_no_finding', 'Finding not found. Run an audit first.' );
		}
		$fix = $finding['fix'];
		if ( ! $fix || 'bounded' !== $fix['kind'] || ! in_array( $fix['risk'], array( 'safe', 'needs_review' ), true ) ) {
			return new \WP_Error( 'bwa_not_bounded', 'This finding has no bounded fix. Follow its brief instead.' );
		}
		$strategy = Fixes::get( $fix['strategy'] );
		if ( ! $strategy ) {
			return new \WP_Error( 'bwa_no_strategy', 'Unknown fix strategy.' );
		}
		$params = $strategy->prepare( (array) $fix['params'] );
		$valid  = rest_validate_value_from_schema( $params, $strategy->schema(), 'params' );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		if ( $strategy->undo_size( $params ) > Fixes::undo_cap() ) {
			$reason = 'The undo data for this fix is larger than the cap, so it cannot be applied automatically. Export the affected data first, then make the change by hand.';
			Runs::set_fix( $finding_id, $finding['run_id'], FixPlan::brief( $reason . ' Finding: ' . $finding['evidence'] )->to_array() );
			return new \WP_Error( 'bwa_undo_too_large', $reason );
		}
		$preview = $strategy->preview( $params );
		if ( is_wp_error( $preview ) ) {
			return $preview;
		}
		$id = Approvals::create_pending(
			array(
				'finding_id'    => $finding_id,
				'run_id'        => $finding['run_id'],
				'strategy'      => $fix['strategy'],
				'params'        => wp_json_encode( $params ),
				'preview'       => wp_json_encode( $preview ),
				'preview_hash'  => self::hash( $fix['strategy'], $params, $preview ),
				'requested_via' => $via,
			)
		);
		return $this->status( $id );
	}

	public function status( $approval_id ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::denied();
		}
		$row = Approvals::get( $approval_id );
		if ( ! $row ) {
			return new \WP_Error( 'bwa_no_approval', 'Approval not found.' );
		}
		$row['approve_url'] = self::url();
		unset( $row['preview_hash'] );
		if ( 'pending' === $row['state'] ) {
			$row['next'] = 'Ask the site owner to open approve_url. Do not poll more than once a minute.';
		}
		if ( 'approved' === $row['state'] ) {
			$row['next'] = 'Call apply-fix with this approval_id.';
		}
		return $row;
	}

	/**
	 * Approve or reject. Called only by the nonce-protected admin screen handler;
	 * refused from REST, WP-CLI and cron.
	 */
	public function decide( $approval_id, $approve ) {
		if ( ! current_user_can( 'manage_options' ) || wp_doing_cron()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return self::denied();
		}
		$extra = $approve ? array( 'approved_by' => get_current_user_id() ) : array();
		return Approvals::transition( $approval_id, 'pending', $approve ? 'approved' : 'rejected', $extra )
			? true
			: new \WP_Error( 'bwa_not_pending', 'This request is no longer pending.' );
	}

	public function apply( $approval_id, $via ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::denied();
		}
		$row = Approvals::get( $approval_id );
		if ( ! $row || 'approved' !== $row['state'] ) {
			return new \WP_Error( 'bwa_not_approved', 'This approval is ' . ( $row ? $row['state'] : 'missing' ) . '. Only an approved, unused, unexpired approval can be applied.' );
		}
		$strategy = Fixes::get( $row['strategy'] );
		$preview  = $strategy ? $strategy->preview( $row['params'] ) : null;
		if ( ! is_array( $preview ) || ! hash_equals( $row['preview_hash'], self::hash( $row['strategy'], $row['params'], $preview ) ) ) {
			return new \WP_Error( 'bwa_preview_changed', 'The site changed since this was approved. Request approval again.' );
		}
		$undo = wp_json_encode( $strategy->snapshot( $row['params'] ) );
		if ( false === $undo || strlen( $undo ) > Fixes::undo_cap() ) {
			return new \WP_Error( 'bwa_undo_too_large', 'The undo data cannot be stored, so nothing was changed.' );
		}
		if ( ! Approvals::transition( $approval_id, 'approved', 'consumed' ) ) {
			return new \WP_Error( 'bwa_not_approved', 'This approval was already used.' );
		}
		// The undo payload is stored before anything changes.
		$log_id = FixLog::add(
			array(
				'finding_id'   => $row['finding_id'],
				'run_id'       => $row['run_id'],
				'approval_id'  => $approval_id,
				'strategy'     => $row['strategy'],
				'params'       => wp_json_encode( $row['params'] ),
				'before_state' => wp_json_encode( $preview['before'] ),
				'undo_payload' => $undo,
				'applied_by'   => get_current_user_id(),
				'applied_via'  => $via,
			)
		);
		if ( ! $log_id ) {
			return new \WP_Error( 'bwa_log_failed', 'The undo record could not be written, so nothing was changed.' );
		}
		$after = $strategy->apply( $row['params'] );
		FixLog::update( $log_id, array( 'after_state' => wp_json_encode( is_wp_error( $after ) ? array( 'error' => $after->get_error_message() ) : $after ) ) );
		return is_wp_error( $after ) ? $after : array(
			'fix_log_id' => $log_id,
			'result'     => $after,
		);
	}

	public function undo( $fix_log_id, $via ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return self::denied();
		}
		$row      = FixLog::get( $fix_log_id );
		$strategy = $row ? Fixes::get( $row['strategy'] ) : null;
		$payload  = $row ? json_decode( (string) $row['undo_payload'], true ) : null;
		if ( ! $strategy || ! is_array( $payload ) ) {
			return new \WP_Error( 'bwa_no_fix', 'Nothing to undo for that ID.' );
		}
		if ( ! FixLog::claim_revert( $fix_log_id ) ) {
			return new \WP_Error( 'bwa_already_reverted', 'This fix was already undone.' );
		}
		$result = $strategy->undo( $payload );
		if ( is_wp_error( $result ) ) {
			FixLog::update( $fix_log_id, array( 'reverted_at' => null ) );
			return $result;
		}
		do_action( 'bwa_fix_reverted', $fix_log_id, $via );
		return true;
	}
}
