<?php
namespace BuildWeb\Audit\Admin;

use BuildWeb\Audit\Data\Runs;

defined( 'ABSPATH' ) || exit;

final class Export {
	public static function send( $format ) {
		$run = Runs::latest();
		if ( ! $run ) {
			wp_die( esc_html__( 'Run an audit first.', 'buildweb-audit' ) );
		}
		unset( $run['state'] );
		$findings = array();
		$offset   = 0;
		do {
			$page     = Runs::findings(
				$run['run_id'],
				array(
					'limit'  => 500,
					'offset' => $offset,
				)
			);
			$findings = array_merge( $findings, $page['items'] );
			$offset  += 500;
		} while ( $offset < $page['total'] );

		nocache_headers();
		$name = 'site-audit-' . gmdate( 'Y-m-d' );
		if ( 'json' === $format ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( "Content-Disposition: attachment; filename=$name.json" );
			echo wp_json_encode( compact( 'run', 'findings' ), JSON_PRETTY_PRINT );
			exit;
		}
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Disposition: attachment; filename=$name.html" );
		echo '<!doctype html><meta charset="utf-8"><title>' . esc_html( get_bloginfo( 'name' ) ) . '</title>';
		echo '<style>body{font:14px/1.5 system-ui;max-width:820px;margin:2em auto;padding:0 1em}h3{margin-bottom:0}.critical{color:#b32d2e}.warning{color:#996800}p{margin:.2em 0}</style>';
		echo '<h1>' . esc_html( get_bloginfo( 'name' ) ) . '</h1><p>' . esc_html( home_url() . ' · ' . $run['started_at'] . ' UTC' ) . '</p>';
		echo '<h2>' . esc_html__( 'Overall score', 'buildweb-audit' ) . ': ' . esc_html( $run['scores']['overall'] ?? '–' ) . '</h2><ul>';
		foreach ( (array) ( $run['scores']['domains'] ?? array() ) as $domain => $score ) {
			echo '<li>' . esc_html( Views::domain_label( $domain ) . ': ' . ( null === $score ? '–' : $score ) ) . '</li>';
		}
		echo '</ul>';
		foreach ( $findings as $f ) {
			if ( ! in_array( $f['status'], array( 'critical', 'warning', 'notice' ), true ) ) {
				continue;
			}
			echo '<h3 class="' . esc_attr( $f['status'] ) . '">' . esc_html( ucfirst( $f['status'] ) . ' · ' . $f['title'] ) . '</h3>';
			echo '<p>' . esc_html( $f['evidence'] ) . '</p><p><em>' . esc_html( $f['explanation'] ) . '</em></p>';
		}
		exit;
	}
}
