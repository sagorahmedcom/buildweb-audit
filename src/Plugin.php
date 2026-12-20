<?php
namespace BuildWeb\Audit;

use BuildWeb\Audit\Abilities\Abilities;
use BuildWeb\Audit\Abilities\Rest;
use BuildWeb\Audit\Admin\Admin;
use BuildWeb\Audit\Core\Runner;
use BuildWeb\Audit\Data\Retention;
use BuildWeb\Audit\Data\Schema;
use BuildWeb\Audit\Data\Settings;
use BuildWeb\Audit\Fixes\Hardening;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function boot() {
		add_action( 'plugins_loaded', array( __CLASS__, 'init' ) );
	}

	public static function init() {
		load_plugin_textdomain( 'buildweb-audit', false, dirname( plugin_basename( BWA_FILE ) ) . '/languages' );
		Hardening::boot();
		Abilities::boot();
		Rest::boot();
		add_action( 'bwa_daily', array( Retention::class, 'prune' ) );
		add_action( 'bwa_run_heavy', array( __CLASS__, 'run_heavy' ) );
		add_action( 'bwa_scheduled_audit', array( __CLASS__, 'scheduled_audit' ) );

		if ( is_admin() ) {
			add_action( 'admin_init', array( Schema::class, 'maybe_upgrade' ) );
			( new Admin() )->init();
		}
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'bwa', Cli\Command::class );
		}
		// The updater is stripped from the wordpress.org build.
		if ( ! defined( 'BWA_DISTRIBUTION_WPORG' ) && class_exists( Updater\GitHubUpdater::class ) ) {
			( new Updater\GitHubUpdater() )->init();
		}
	}

	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			wp_die(
				esc_html__( 'BuildWeb Audit does not support network activation. Activate it on a single site instead.', 'buildweb-audit' ),
				'',
				array( 'back_link' => true )
			);
		}
		Schema::install();
		if ( ! wp_next_scheduled( 'bwa_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bwa_daily' );
		}
		Settings::sync_schedule();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'bwa_daily' );
		wp_clear_scheduled_hook( 'bwa_scheduled_audit' );
		wp_unschedule_hook( 'bwa_run_heavy' );
	}

	public static function run_heavy( $run_id ) {
		$runner   = new Runner();
		$progress = $runner->step( (int) $run_id, 20 );
		if ( $progress && ! $progress['finished'] ) {
			wp_schedule_single_event( time() + 30, 'bwa_run_heavy', array( (int) $run_id ) );
		}
	}

	public static function scheduled_audit() {
		( new Runner() )->run(
			array(
				'profile'     => 'full',
				'trigger'     => 'cron',
				'defer_heavy' => true,
			)
		);
	}
}
