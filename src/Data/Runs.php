<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

// Table names come from Schema::table(); all values go through prepare().
// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

final class Runs {

	public static function create( array $data ) {
		global $wpdb;
		$data['started_at'] = current_time( 'mysql', true );
		$wpdb->insert( Schema::table( 'runs' ), $data );
		return (int) $wpdb->insert_id;
	}

	public static function update( $run_id, array $data ) {
		global $wpdb;
		$wpdb->update( Schema::table( 'runs' ), $data, array( 'run_id' => (int) $run_id ) );
	}

	public static function get( $run_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'runs' ) . ' WHERE run_id = %d', $run_id ), ARRAY_A );
		return $row ? self::decode_run( $row ) : null;
	}

	public static function latest( $profile = '', $before = 0 ) {
		global $wpdb;
		$sql  = 'SELECT run_id FROM ' . Schema::table( 'runs' ) . ' WHERE finished_at IS NOT NULL';
		$args = array();
		if ( $profile ) {
			$sql   .= ' AND profile = %s';
			$args[] = $profile;
		}
		if ( $before ) {
			$sql   .= ' AND run_id < %d';
			$args[] = $before;
		}
		$sql .= ' ORDER BY run_id DESC LIMIT 1';
		$id   = $wpdb->get_var( $args ? $wpdb->prepare( $sql, $args ) : $sql );
		return $id ? self::get( $id ) : null;
	}

	public static function all( $limit = 50 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT run_id, started_at, finished_at, duration_ms, trigger_type, profile, site_type, scores, counts FROM ' . Schema::table( 'runs' ) . ' ORDER BY run_id DESC LIMIT %d', $limit ), ARRAY_A );
		return array_map( array( self::class, 'decode_run' ), (array) $rows );
	}

	private static function decode_run( array $row ) {
		foreach ( array( 'scores', 'counts', 'state' ) as $k ) {
			if ( array_key_exists( $k, $row ) ) {
				$row[ $k ] = $row[ $k ] ? json_decode( $row[ $k ], true ) : null;
			}
		}
		$row['run_id'] = (int) $row['run_id'];
		$row['status'] = $row['finished_at'] ? 'finished' : 'running';
		return $row;
	}

	/** @param \BuildWeb\Audit\Core\Finding[] $findings */
	public static function add_findings( $run_id, array $findings ) {
		global $wpdb;
		static $seen = array();
		foreach ( $findings as $f ) {
			$id = substr( $f->id, 0, 190 );
			if ( isset( $seen[ $run_id ][ $id ] ) ) {
				continue;
			}
			$seen[ $run_id ][ $id ] = true;
			$wpdb->insert(
				Schema::table( 'findings' ),
				array(
					'run_id'      => $run_id,
					'finding_id'  => $id,
					'check_id'    => $f->check_id,
					'domain'      => $f->domain,
					'status'      => $f->status,
					'skip_reason' => $f->skip_reason,
					'title'       => $f->title,
					'explanation' => $f->explanation,
					'evidence'    => wp_check_invalid_utf8( (string) $f->evidence, true ),
					'metrics'     => wp_json_encode( $f->metrics ),
					'subject'     => substr( (string) $f->subject, 0, 190 ),
					'fix'         => $f->fix ? wp_json_encode( $f->fix->to_array() ) : null,
				)
			);
		}
	}

	public static function statuses( $run_id ) {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT finding_id, check_id, status FROM ' . Schema::table( 'findings' ) . ' WHERE run_id = %d', $run_id ), ARRAY_A );
	}

	/** @param array $args domain, status, min_severity, limit, offset, include_snoozed. */
	public static function findings( $run_id, array $args ) {
		global $wpdb;
		$where  = array( 'run_id = %d' );
		$values = array( (int) $run_id );
		foreach ( array( 'domain', 'status' ) as $k ) {
			if ( ! empty( $args[ $k ] ) ) {
				$where[]  = "$k = %s";
				$values[] = $args[ $k ];
			}
		}
		if ( ! empty( $args['min_severity'] ) ) {
			$levels  = array( 'notice', 'warning', 'critical' );
			$from    = array_search( $args['min_severity'], $levels, true );
			$set     = array_slice( $levels, (int) $from );
			$where[] = 'status IN (' . implode( ',', array_fill( 0, count( $set ), '%s' ) ) . ')';
			$values  = array_merge( $values, $set );
		}
		if ( isset( $args['include_snoozed'] ) && ! $args['include_snoozed'] ) {
			$snoozed = Snoozes::active_ids();
			if ( $snoozed ) {
				$where[] = 'finding_id NOT IN (' . implode( ',', array_fill( 0, count( $snoozed ), '%s' ) ) . ')';
				$values  = array_merge( $values, $snoozed );
			}
		}
		$from  = ' FROM ' . Schema::table( 'findings' ) . ' WHERE ' . implode( ' AND ', $where );
		$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*)' . $from, $values ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders

		$limit    = min( 500, max( 1, (int) ( $args['limit'] ?? 20 ) ) );
		$offset   = max( 0, (int) ( $args['offset'] ?? 0 ) );
		$order    = " ORDER BY CASE status WHEN 'critical' THEN 0 WHEN 'warning' THEN 1 WHEN 'notice' THEN 2 WHEN 'error' THEN 3 WHEN 'skipped' THEN 4 ELSE 5 END, id";
		$values[] = $limit;
		$values[] = $offset;
		$rows     = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT *' . $from . $order . ' LIMIT %d OFFSET %d', $values ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
		return array(
			'total'  => $total,
			'limit'  => $limit,
			'offset' => $offset,
			'items'  => array_map( array( self::class, 'decode_finding' ), $rows ),
		);
	}

	/** One finding, from the given run or the newest run that has it. */
	public static function finding( $finding_id, $run_id = 0 ) {
		global $wpdb;
		$sql    = 'SELECT * FROM ' . Schema::table( 'findings' ) . ' WHERE finding_id = %s';
		$values = array( $finding_id );
		if ( $run_id ) {
			$sql     .= ' AND run_id = %d';
			$values[] = $run_id;
		}
		$row = $wpdb->get_row( $wpdb->prepare( $sql . ' ORDER BY run_id DESC LIMIT 1', $values ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
		return $row ? self::decode_finding( $row ) : null;
	}

	public static function set_fix( $finding_id, $run_id, array $fix ) {
		global $wpdb;
		$wpdb->update(
			Schema::table( 'findings' ),
			array( 'fix' => wp_json_encode( $fix ) ),
			array(
				'finding_id' => $finding_id,
				'run_id'     => $run_id,
			)
		);
	}

	private static function decode_finding( array $row ) {
		unset( $row['id'] );
		$row['run_id']  = (int) $row['run_id'];
		$row['metrics'] = json_decode( (string) $row['metrics'], true );
		$row['fix']     = $row['fix'] ? json_decode( $row['fix'], true ) : null;
		return $row;
	}

	/** Fixed means: was an issue before, and the newer run actually checked it again. */
	public static function compare( $old_id, $new_id ) {
		$old = self::get( $old_id );
		$new = self::get( $new_id );
		if ( ! $old || ! $new ) {
			return new \WP_Error( 'bwa_no_run', 'Run not found.' );
		}
		if ( $old['profile'] !== $new['profile'] ) {
			return new \WP_Error( 'bwa_profile_mismatch', 'Runs used different profiles and cannot be compared.' );
		}
		$issues              = array( 'notice', 'warning', 'critical' );
		$collect             = static function ( $rows ) use ( $issues ) {
			$found   = array();
			$checked = array();
			$blind   = array();
			foreach ( $rows as $r ) {
				if ( in_array( $r['status'], $issues, true ) ) {
					$found[ $r['finding_id'] ] = $r['check_id'];
				}
				if ( 'skipped' === $r['status'] || 'error' === $r['status'] ) {
					$blind[ $r['check_id'] ] = true;
				} else {
					$checked[ $r['check_id'] ] = true;
				}
			}
			return array( $found, array_diff_key( $checked, $blind ) );
		};
		list( $a )           = $collect( self::statuses( $old_id ) );
		list( $b, $checked ) = $collect( self::statuses( $new_id ) );

		$fixed = array();
		foreach ( array_diff_key( $a, $b ) as $id => $check ) {
			if ( isset( $checked[ $check ] ) ) {
				$fixed[] = $id;
			}
		}
		return array(
			'from'      => (int) $old_id,
			'to'        => (int) $new_id,
			'fixed'     => $fixed,
			'new'       => array_keys( array_diff_key( $b, $a ) ),
			'unchanged' => array_keys( array_intersect_key( $b, $a ) ),
		);
	}

	public static function delete( $run_id ) {
		global $wpdb;
		$wpdb->delete( Schema::table( 'findings' ), array( 'run_id' => (int) $run_id ) );
		$wpdb->delete( Schema::table( 'runs' ), array( 'run_id' => (int) $run_id ) );
	}
}
