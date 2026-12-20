<?php
namespace BuildWeb\Audit\Admin;

use BuildWeb\Audit\Core\Registry;
use BuildWeb\Audit\Core\Score;
use BuildWeb\Audit\Data\Approvals;
use BuildWeb\Audit\Data\FixLog;
use BuildWeb\Audit\Data\Runs;
use BuildWeb\Audit\Data\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * What the screens show. Printed into the page or sent over cookie-authenticated
 * admin-ajax only: it carries the approval nonces, so it must never be a REST route.
 */
final class Data {

	public static function for_page( $page ) {
		// A one-area run must not pass for the state of the whole site.
		$run  = Runs::latest( 'full' );
		$run  = $run ? $run : Runs::latest();
		$data = array(
			'page'    => $page,
			'urls'    => array(
				'post'  => admin_url( 'admin-post.php' ),
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'admin' => admin_url( 'admin.php' ),
			),
			'nonces'  => array(),
			'domains' => array(),
			'pending' => Approvals::count_pending(),
			'run'     => null,
		);
		foreach ( array( 'run', 'request', 'apply', 'undo', 'snooze', 'settings', 'export' ) as $action ) {
			$data['nonces'][ $action ] = wp_create_nonce( 'bwa_' . $action );
		}

		$prev = $run ? Runs::latest( $run['profile'], $run['run_id'] ) : null;
		foreach ( Registry::DOMAINS as $d ) {
			$score             = $run['scores']['domains'][ $d ] ?? null;
			$old               = $prev['scores']['domains'][ $d ] ?? null;
			$data['domains'][] = array(
				'id'    => $d,
				'label' => Views::domain_label( $d ),
				'score' => $score,
				'band'  => Score::band( $score ),
				'delta' => null === $score || null === $old ? null : $score - $old,
			);
		}
		if ( $run ) {
			$data['run'] = array(
				'finished_at' => $run['finished_at'],
				'profile'     => strtok( $run['profile'], ':' ),
				'overall'     => $run['scores']['overall'] ?? null,
			);
		}

		if ( 'bwa' === $page && $run ) {
			$found          = Runs::findings(
				$run['run_id'],
				array(
					'min_severity'    => 'notice',
					'include_snoozed' => false,
					'limit'           => 3,
				)
			);
			$data['top']    = array_map( array( self::class, 'plain' ), $found['items'] );
			$data['issues'] = $found['total'];
		}
		if ( 'bwa-report' === $page && $run ) {
			$data['findings'] = self::findings( $run['run_id'] );
		}
		if ( 'bwa-approvals' === $page ) {
			$data['approvals'] = self::approvals();
		}
		if ( 'bwa-history' === $page ) {
			$data['runs']  = array();
			$data['fixes'] = FixLog::all();
			foreach ( Runs::all( 30 ) as $r ) {
				$data['runs'][] = array(
					'run_id'  => (int) $r['run_id'],
					'started' => $r['started_at'],
					'profile' => strtok( $r['profile'], ':' ),
					'trigger' => $r['trigger_type'],
					'score'   => $r['scores']['overall'] ?? null,
				);
			}
		}
		if ( 'bwa-settings' === $page ) {
			$data['settings'] = Settings::all();
		}
		return $data;
	}

	private static function findings( $run_id ) {
		$items = array();
		do {
			$batch = Runs::findings(
				$run_id,
				array(
					'include_snoozed' => false,
					'limit'           => 500,
					'offset'          => count( $items ), // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops
				)
			);
			$items = array_merge( $items, $batch['items'] );
			$more  = $batch['items'] && count( $items ) < $batch['total'];
		} while ( $more );
		return array_map( array( self::class, 'plain' ), $items );
	}

	private static function plain( array $f ) {
		$plain      = Plain::get( $f['check_id'] );
		$f['plain'] = $plain ? $plain : array(
			'title' => $f['title'],
			'why'   => $f['explanation'],
			'how'   => $f['fix']['brief'] ?? '',
		);
		return $f;
	}

	private static function approvals() {
		$out = array();
		foreach ( array_merge( Approvals::in_state( 'pending' ), Approvals::in_state( 'approved' ) ) as $a ) {
			$finding       = Runs::finding( $a['finding_id'], $a['run_id'] );
			$a['title']    = $finding['title'] ?? $a['finding_id'];
			$a['nonce']    = wp_create_nonce( 'bwa_decide_' . $a['approval_id'] );
			$a['evidence'] = $finding['evidence'] ?? '';
			$out[]         = $a;
		}
		return $out;
	}
}
