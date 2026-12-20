<?php
namespace BuildWeb\Audit\Data;

defined( 'ABSPATH' ) || exit;

final class Schema {
	const VERSION = '1';
	const TABLES  = array( 'runs', 'findings', 'approvals', 'fix_log', 'snoozes' );

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'bwa_' . $name;
	}

	public static function maybe_upgrade() {
		if ( get_option( 'bwa_db_version' ) !== self::VERSION ) {
			self::install();
		}
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();

		dbDelta(
			'CREATE TABLE ' . self::table( 'runs' ) . " (
			run_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			started_at datetime NOT NULL,
			finished_at datetime NULL,
			duration_ms int(11) NOT NULL DEFAULT 0,
			trigger_type varchar(20) NOT NULL,
			wp_version varchar(20) NOT NULL,
			php_version varchar(20) NOT NULL,
			profile varchar(60) NOT NULL,
			site_type varchar(20) NOT NULL,
			scores text NULL,
			counts text NULL,
			state longtext NULL,
			PRIMARY KEY  (run_id),
			KEY profile (profile)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'findings' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			run_id bigint(20) unsigned NOT NULL,
			finding_id varchar(190) NOT NULL,
			check_id varchar(100) NOT NULL,
			domain varchar(20) NOT NULL,
			status varchar(10) NOT NULL,
			skip_reason text NULL,
			title text NOT NULL,
			explanation text NULL,
			evidence text NULL,
			metrics longtext NULL,
			subject varchar(190) NOT NULL DEFAULT '',
			fix longtext NULL,
			PRIMARY KEY  (id),
			KEY run_status (run_id,status),
			KEY finding_id (finding_id)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'approvals' ) . " (
			approval_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			finding_id varchar(190) NOT NULL,
			run_id bigint(20) unsigned NOT NULL,
			state varchar(10) NOT NULL,
			strategy varchar(60) NOT NULL,
			params longtext NOT NULL,
			preview longtext NOT NULL,
			preview_hash char(64) NOT NULL,
			requested_via varchar(20) NOT NULL,
			requested_at datetime NOT NULL,
			approved_by bigint(20) unsigned NULL,
			approved_at datetime NULL,
			expires_at datetime NOT NULL,
			PRIMARY KEY  (approval_id),
			KEY state (state)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'fix_log' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			finding_id varchar(190) NOT NULL,
			run_id bigint(20) unsigned NOT NULL,
			approval_id bigint(20) unsigned NOT NULL,
			strategy varchar(60) NOT NULL,
			params longtext NULL,
			before_state longtext NULL,
			after_state longtext NULL,
			undo_payload longtext NULL,
			applied_by bigint(20) unsigned NOT NULL,
			applied_via varchar(10) NOT NULL,
			applied_at datetime NOT NULL,
			reverted_at datetime NULL,
			PRIMARY KEY  (id),
			KEY approval_id (approval_id)
			) $c;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'snoozes' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			finding_id varchar(190) NOT NULL,
			reason text NOT NULL,
			snoozed_by bigint(20) unsigned NOT NULL,
			until_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY finding_id (finding_id)
			) $c;"
		);
		update_option( 'bwa_db_version', self::VERSION, false );
	}
}
