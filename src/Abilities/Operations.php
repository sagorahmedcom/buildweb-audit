<?php
namespace BuildWeb\Audit\Abilities;

use BuildWeb\Audit\Approvals\Manager;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\Registry;
use BuildWeb\Audit\Core\Runner;
use BuildWeb\Audit\Data\Runs;
use BuildWeb\Audit\Data\Settings;
use BuildWeb\Audit\Data\Snoozes;

defined( 'ABSPATH' ) || exit;

/** One list of operations, exposed as abilities, REST routes and WP-CLI commands. */
final class Operations {

	public static function all() {
		$id     = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		$string = array( 'type' => 'string' );
		$list   = array(
			'type'  => 'array',
			'items' => $string,
		);
		$op     = static function ( $method, $description, $props = array(), $required = array(), $readonly = true, $destructive = false ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter, Universal.NamingConventions.NoReservedKeywordParameterNames
			$schema = array(
				'type'                 => 'object',
				'properties'           => $props,
				'additionalProperties' => false,
				'default'              => array(),
			);
			if ( $required ) {
				$schema['required'] = $required;
				unset( $schema['default'] );
			}
			return compact( 'method', 'description', 'schema', 'readonly', 'destructive' );
		};

		return array(
			'list-checks'         => $op( 'list_checks', 'What this site can audit: checks, domains, applicability and which are skipped.' ),
			'get-site-snapshot'   => $op( 'snapshot', 'Environment, inventory and derived site type.' ),
			'run-audit'           => $op(
				'run_audit',
				'Runs an audit. Returns run_id, scores and counts, not the findings.',
				array(
					'domains' => $list,
					'checks'  => $list,
					'profile' => $string,
				),
				array(),
				false
			),
			'get-findings'        => $op(
				'get_findings',
				'Findings of a run, paginated.',
				array(
					'run_id'          => $id,
					'domain'          => $string,
					'status'          => $string,
					'min_severity'    => array(
						'type' => 'string',
						'enum' => array( 'notice', 'warning', 'critical' ),
					),
					'limit'           => $id,
					'offset'          => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
					'include_snoozed' => array( 'type' => 'boolean' ),
				)
			),
			'get-finding'         => $op(
				'get_finding',
				'One finding in full, including its fix plan.',
				array(
					'finding_id' => $string,
					'run_id'     => $id,
				),
				array( 'finding_id' )
			),
			'get-run-summary'     => $op( 'summary', 'Scores plus deltas against the previous run of the same profile.', array( 'run_id' => $id ) ),
			'compare-runs'        => $op(
				'compare',
				'Fixed, new and unchanged findings between two runs.',
				array(
					'from' => $id,
					'to'   => $id,
				),
				array( 'from', 'to' )
			),
			'get-approval-status' => $op( 'approval_status', 'State of an approval request.', array( 'approval_id' => $id ), array( 'approval_id' ) ),
			'request-approval'    => $op( 'request_approval', 'Creates a pending approval with a preview. The site owner approves it in wp-admin.', array( 'finding_id' => $string ), array( 'finding_id' ), false ),
			'apply-fix'           => $op( 'apply_fix', 'Applies a fix the owner has approved.', array( 'approval_id' => $id ), array( 'approval_id' ), false, true ),
			'undo-fix'            => $op( 'undo_fix', 'Reverts an applied fix.', array( 'fix_log_id' => $id ), array( 'fix_log_id' ), false, true ),
			'snooze-finding'      => $op(
				'snooze',
				'Hides a finding until a date (YYYY-MM-DD).',
				array(
					'finding_id' => $string,
					'reason'     => $string,
					'until'      => $string,
				),
				array( 'finding_id', 'reason', 'until' ),
				false
			),
		);
	}

	public static function run( $name, $input, $via ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error( 'bwa_forbidden', 'You are not allowed to do that.', array( 'status' => 403 ) );
		}
		$method = self::all()[ $name ]['method'];
		return self::$method( (array) $input, $via );
	}

	private static function list_checks() {
		$ctx = Context::build();
		$off = (array) Settings::get( 'disabled_checks' );
		$out = array();
		foreach ( Registry::all() as $id => $class ) {
			$out[] = array(
				'id'         => $id,
				'domain'     => $class::domain(),
				'title'      => $class::title(),
				'cost'       => $class::cost(),
				'requires'   => $class::requires(),
				'applicable' => $class::is_applicable( $ctx ),
				'disabled'   => in_array( $id, $off, true ),
			);
		}
		return array(
			'checks'   => $out,
			'profiles' => array_keys( Registry::profiles() ),
		);
	}

	private static function snapshot() {
		return Context::build()->environment_snapshot();
	}

	private static function run_audit( array $in, $via ) {
		$run = ( new Runner() )->run(
			array(
				'domains'     => $in['domains'] ?? array(),
				'checks'      => $in['checks'] ?? array(),
				'profile'     => $in['profile'] ?? 'full',
				'trigger'     => 'cli' === $via ? 'cli' : 'ability',
				'defer_heavy' => 'cli' !== $via,
			)
		);
		if ( 'running' === $run['status'] ) {
			$run['note'] = 'Heavy checks continue in the background; findings so far are available.';
		}
		return $run;
	}

	private static function need_run( $run_id ) {
		$run = $run_id ? Runs::get( $run_id ) : Runs::latest();
		if ( ! $run ) {
			return new \WP_Error( 'bwa_no_run', 'No such run. Run an audit first.' );
		}
		unset( $run['state'] );
		return $run;
	}

	private static function get_findings( array $in ) {
		$run = self::need_run( $in['run_id'] ?? 0 );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		$in['include_snoozed'] = ! empty( $in['include_snoozed'] );
		$out                   = Runs::findings( $run['run_id'], $in );
		// The list stays small; get-finding has the rest.
		$out['items']  = array_map(
			static function ( $f ) {
				return array(
					'finding_id' => $f['finding_id'],
					'domain'     => $f['domain'],
					'status'     => $f['status'],
					'title'      => $f['title'],
					'evidence'   => $f['evidence'],
					'fix_kind'   => $f['fix']['kind'] ?? null,
				);
			},
			$out['items']
		);
		$out['run_id'] = $run['run_id'];
		return $out;
	}

	private static function get_finding( array $in ) {
		$f = Runs::finding( $in['finding_id'], $in['run_id'] ?? 0 );
		return $f ? $f : new \WP_Error( 'bwa_no_finding', 'Finding not found.' );
	}

	private static function summary( array $in ) {
		$run = self::need_run( $in['run_id'] ?? 0 );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		$prev   = Runs::latest( $run['profile'], $run['run_id'] );
		$deltas = array();
		if ( $prev && $run['scores'] ) {
			foreach ( $run['scores']['domains'] as $domain => $score ) {
				$old               = $prev['scores']['domains'][ $domain ] ?? null;
				$deltas[ $domain ] = null === $score || null === $old ? null : $score - $old;
			}
		}
		$run['previous_run_id'] = $prev ? $prev['run_id'] : null;
		$run['deltas']          = $deltas;
		return $run;
	}

	private static function compare( array $in ) {
		return Runs::compare( $in['from'], $in['to'] );
	}

	private static function approval_status( array $in ) {
		return ( new Manager() )->status( $in['approval_id'] );
	}

	private static function request_approval( array $in, $via ) {
		return ( new Manager() )->request( $in['finding_id'], $via );
	}

	private static function apply_fix( array $in, $via ) {
		return ( new Manager() )->apply( $in['approval_id'], $via );
	}

	private static function undo_fix( array $in, $via ) {
		$r = ( new Manager() )->undo( $in['fix_log_id'], $via );
		return is_wp_error( $r ) ? $r : array( 'reverted' => true );
	}

	private static function snooze( array $in ) {
		$until = strtotime( $in['until'] . ' 00:00:00 UTC' );
		if ( ! $until || $until <= time() ) {
			return new \WP_Error( 'bwa_bad_date', 'until must be a future date, YYYY-MM-DD.' );
		}
		Snoozes::add( sanitize_text_field( $in['finding_id'] ), sanitize_textarea_field( $in['reason'] ), $until );
		return array( 'snoozed' => true );
	}
}
