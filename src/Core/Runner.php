<?php
namespace BuildWeb\Audit\Core;

use BuildWeb\Audit\Data\Runs;
use BuildWeb\Audit\Data\Settings;

defined( 'ABSPATH' ) || exit;

final class Runner {

	/**
	 * Creates a run and its queue without executing anything.
	 *
	 * @param array $args domains, checks, profile, trigger.
	 * @return int Run ID.
	 */
	public function start( array $args = array() ) {
		$domains = array_values( array_intersect( Registry::DOMAINS, (array) ( $args['domains'] ?? array() ) ) );
		$checks  = array_values( array_map( 'strval', (array) ( $args['checks'] ?? array() ) ) );
		$profile = (string) ( $args['profile'] ?? 'full' );
		if ( ! isset( Registry::profiles()[ $profile ] ) ) {
			$profile = 'full';
		}
		$queue = Registry::resolve( $profile, $domains, $checks );

		// Heavy checks go last so scores for the rest arrive first.
		uasort(
			$queue,
			static function ( $a, $b ) {
				return (int) ( 'heavy' === $a::cost() ) <=> (int) ( 'heavy' === $b::cost() );
			}
		);

		// A filtered run is labelled so it is never compared against an unfiltered one.
		$label = $profile;
		if ( $domains || $checks ) {
			$label .= ':' . substr( md5( wp_json_encode( array( $domains, $checks ) ) ), 0, 8 );
		}

		$ctx = Context::build();
		return Runs::create(
			array(
				'trigger_type' => (string) ( $args['trigger'] ?? 'manual' ),
				'wp_version'   => $ctx->wp_version,
				'php_version'  => $ctx->php_version,
				'profile'      => $label,
				'site_type'    => $ctx->site_type,
				'state'        => wp_json_encode(
					array(
						'queue' => array_keys( $queue ),
						'total' => count( $queue ),
						'pages' => array(),
						'start' => microtime( true ),
					)
				),
			)
		);
	}

	/**
	 * Runs queued checks until the time budget is used.
	 *
	 * @return array|null done, total, current, finished, heavy_left.
	 */
	public function step( $run_id, $budget = 10, $include_heavy = true ) {
		$run = Runs::get( $run_id );
		if ( ! $run || ! $run['state'] ) {
			return null;
		}
		$state = $run['state'];
		$ctx   = Context::build( (array) $state['pages'] );
		$all   = Registry::all();
		$off   = (array) Settings::get( 'disabled_checks' );
		$began = microtime( true );
		$last  = '';

		while ( $state['queue'] ) {
			$id    = $state['queue'][0]; // phpcs:ignore Generic.Formatting.MultipleStatementAlignment
			$class_name = $all[ $id ] ?? null;
			if ( $class_name && 'heavy' === $class_name::cost() && ! $include_heavy ) {
				break;
			}
			array_shift( $state['queue'] );
			if ( ! $class_name ) {
				continue;
			}
			$findings = $this->execute( $class_name, $ctx, $off );
			Runs::add_findings( $run_id, $findings );
			$last = $class_name::title();
			if ( microtime( true ) - $began >= $budget ) {
				break;
			}
		}

		$state['pages'] = $ctx->fetcher->cache();
		$total          = (int) $state['total'];
		$left           = count( $state['queue'] );
		$heavy_left     = 0;
		foreach ( $state['queue'] as $id ) {
			$heavy_left += isset( $all[ $id ] ) && 'heavy' === $all[ $id ]::cost() ? 1 : 0;
		}
		Runs::update( $run_id, array( 'state' => wp_json_encode( $state ) ) );
		if ( ! $left || $heavy_left === $left ) {
			$this->summarise( $run_id, ! $left, $state['start'] );
		}
		return array(
			'done'       => $total - $left,
			'total'      => $total,
			'current'    => $last,
			'finished'   => 0 === $left,
			'heavy_left' => $heavy_left,
		);
	}

	/** Runs to completion, or defers heavy checks to cron. Returns the run row. */
	public function run( array $args = array() ) {
		$run_id = $this->start( $args );
		$heavy  = empty( $args['defer_heavy'] );
		do {
			$p = $this->step( $run_id, 30, $heavy );
		} while ( $p && ! $p['finished'] && ( $heavy || $p['heavy_left'] < $p['total'] - $p['done'] ) );

		if ( $p && ! $p['finished'] ) {
			wp_schedule_single_event( time() + 5, 'bwa_run_heavy', array( $run_id ) );
		}
		$run = Runs::get( $run_id );
		unset( $run['state'] );
		return $run;
	}

	/** @return Finding[] One broken check never kills a run. */
	private function execute( $class_name, Context $ctx, array $off ) {
		$check = null;
		try {
			$check = new $class_name();
			$skip  = $this->skip_reason( $class_name, $ctx, $off );
			if ( null !== $skip ) {
				return array( $check->finding( 'skipped', $skip, array( 'skip_reason' => $skip ) ) );
			}
			return $check->run( $ctx )->findings;
		} catch ( \Throwable $e ) {
			return $check ? array( $check->finding( 'error', get_class( $e ) . ': ' . $e->getMessage() ) ) : array();
		}
	}

	private function skip_reason( $class_name, Context $ctx, array $off ) {
		if ( in_array( $class_name::id(), $off, true ) ) {
			return 'disabled in settings';
		}
		if ( ! $class_name::is_applicable( $ctx ) ) {
			return 'not applicable to this site';
		}
		$limit = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
		if ( $limit > 0 && memory_get_usage( true ) > $limit * 0.85 ) {
			return 'skipped to stay under the memory limit';
		}
		if ( in_array( 'query_monitor', $class_name::requires(), true ) && ! $ctx->query_monitor ) {
			return 'needs Query Monitor';
		}
		if ( in_array( 'page', $class_name::requires(), true ) && ! $ctx->pages() ) {
			return $ctx->page_failure();
		}
		return null;
	}

	private function summarise( $run_id, $finished, $started ) {
		$rows   = Runs::statuses( $run_id );
		$all    = Registry::all();
		$worst  = array();
		$counts = array_fill_keys( array_keys( Score::RANK ), 0 );
		foreach ( $rows as $r ) {
			++$counts[ $r['status'] ];
			$id = $r['check_id'];
			if ( ! isset( $worst[ $id ] ) || Score::RANK[ $r['status'] ] > Score::RANK[ $worst[ $id ] ] ) {
				$worst[ $id ] = $r['status'];
			}
		}
		$by_domain = array();
		foreach ( $worst as $id => $status ) {
			if ( isset( $all[ $id ] ) ) {
				$by_domain[ $all[ $id ]::domain() ][] = array( $status, $all[ $id ]::weight() );
			}
		}
		$domains = array();
		foreach ( $by_domain as $domain => $checks ) {
			$domains[ $domain ] = Score::domain( $checks );
		}
		$data = array(
			'scores' => wp_json_encode(
				array(
					'overall' => Score::overall( $domains ),
					'domains' => $domains,
				)
			),
			'counts' => wp_json_encode( $counts ),
		);
		if ( $finished ) {
			$data['finished_at'] = current_time( 'mysql', true );
			$data['duration_ms'] = (int) ( ( microtime( true ) - $started ) * 1000 );
			$data['state']       = null;
		}
		Runs::update( $run_id, $data );
	}
}
