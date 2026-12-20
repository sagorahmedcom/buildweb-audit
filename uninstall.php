<?php
/**
 * Removes all data, unless "keep my data" is ticked.
 *
 * @package BuildWeb\Audit
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$bwa_settings = (array) get_option( 'bwa_settings', array() );
wp_clear_scheduled_hook( 'bwa_daily' );
wp_clear_scheduled_hook( 'bwa_scheduled_audit' );
wp_unschedule_hook( 'bwa_run_heavy' );

if ( ! empty( $bwa_settings['keep_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'runs', 'findings', 'approvals', 'fix_log', 'snoozes' ) as $bwa_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}bwa_{$bwa_table}" ); // phpcs:ignore WordPress.DB
}
foreach ( array( 'bwa_settings', 'bwa_db_version', 'bwa_hardening' ) as $bwa_option ) {
	delete_option( $bwa_option );
}
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_bwa_' ) . '%', $wpdb->esc_like( '_transient_timeout_bwa_' ) . '%' ) ); // phpcs:ignore WordPress.DB
delete_site_transient( 'bwa_release' );
