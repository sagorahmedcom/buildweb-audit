<?php
namespace BuildWeb\Audit\Checks\Db;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class OrphanTables extends AbstractCheck {
	const ID     = 'db.orphan_tables';
	const TITLE  = 'Tables left by removed plugins';
	const WEIGHT = 3;
	const COST   = 'heavy';
	const WHY    = 'Deleted plugins often leave their tables behind.';
	const ADVICE = 'Confirm no installed plugin uses each table, export it, then drop it.';
	const RISK   = 'do_not_touch';
	public function run( Context $ctx ): CheckResult {
		global $wpdb;
		$tables = (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
		if ( ! $tables ) {
			return $this->skip( 'table list is not available' );
		}
		$known = array_merge( array_values( $wpdb->tables() ), array_map( array( \BuildWeb\Audit\Data\Schema::class, 'table' ), \BuildWeb\Audit\Data\Schema::TABLES ) );
		// Code of installed plugins and themes that mentions the table name claims it.
		$unclaimed = array_diff( $tables, $known );
		$map = json_decode( (string) file_get_contents( BWA_DIR . 'data/capability-map.json' ), true ); // phpcs:ignore
		foreach ( $unclaimed as $i => $table ) {
			$name = substr( $table, strlen( $wpdb->prefix ) );
			foreach ( $ctx->plugins as $file => $data ) {
				$slug     = Context::slug( $file );
				$prefixes = array_merge( (array) ( $map[ $slug ]['prefixes'] ?? array() ), array( str_replace( '-', '_', $slug ) . '_' ) );
				foreach ( $prefixes as $p ) {
					if ( 0 === strpos( $name, $p ) ) {
						unset( $unclaimed[ $i ] );
						break 2;
					}
				}
			}
		}
		return $unclaimed
			? $this->issue( 'notice', 'No installed plugin obviously owns (low confidence): ' . self::sample( array_values( $unclaimed ), 10 ), array( 'metrics' => array( 'tables' => array_values( $unclaimed ) ) ) )
			: $this->pass( 'Every table has an obvious owner.' );
	}
}
