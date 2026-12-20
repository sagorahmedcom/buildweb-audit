<?php
/**
 * Integration tests. Usage: BWA_WP=/path/to/wordpress php tests/run.php
 * The plugin must be present at wp-content/plugins/buildweb-audit of a THROWAWAY site.
 */
$root = getenv( 'BWA_WP' );
if ( ! $root || ! file_exists( $root . '/wp-load.php' ) ) {
	fwrite( STDERR, "Set BWA_WP to a throwaway WordPress root.\n" );
	exit( 2 );
}
$_SERVER['HTTP_HOST'] = 'localhost';
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( ! is_plugin_active( 'buildweb-audit/buildweb-audit.php' ) ) {
	activate_plugin( 'buildweb-audit/buildweb-audit.php' );
}
require_once WP_PLUGIN_DIR . '/buildweb-audit/buildweb-audit.php';
require __DIR__ . '/fixtures.php';
// Activating above happens after plugins_loaded, so hook the plugin up by hand on a fresh site.
if ( ! has_action( 'bwa_run_heavy' ) ) {
	\BuildWeb\Audit\Plugin::init();
}

use BuildWeb\Audit\Approvals\Manager;
use BuildWeb\Audit\Core\Registry;
use BuildWeb\Audit\Core\Runner;
use BuildWeb\Audit\Core\Score;
use BuildWeb\Audit\Data\Runs;
use BuildWeb\Audit\Data\Schema;

$GLOBALS['fails'] = 0;
function ok( $cond, $name ) {
	echo ( $cond ? 'ok   ' : 'FAIL ' ) . $name . "\n";
	if ( ! $cond ) {
		++$GLOBALS['fails'];
	}
}
function seed_transients() {
	global $wpdb;
	foreach ( array( 'a', 'b', 'c' ) as $k ) {
		set_transient( 'bwat_' . $k, 'v' . $k, 100 );
		update_option( '_transient_timeout_bwat_' . $k, time() - 500 );
	}
	wp_cache_flush();
}

Schema::install();
wp_set_current_user( 1 );

// Scoring.
ok( 100 === Score::points( 'pass' ) && 85 === Score::points( 'notice' ) && 50 === Score::points( 'warning' ) && 0 === Score::points( 'critical' ), 'status points' );
ok( null === Score::points( 'skipped' ) && null === Score::points( 'error' ), 'skipped/error excluded' );
ok( 69 === Score::domain( array( array( 'pass', 10 ), array( 'pass', 10 ), array( 'critical', 1 ) ) ), 'critical caps domain at 69' );
ok( 75 === Score::domain( array( array( 'pass', 1 ), array( 'warning', 1 ), array( 'skipped', 10 ), array( 'error', 10 ) ) ), 'weighted mean ignores skipped' );
ok( null === Score::domain( array( array( 'skipped', 5 ) ) ), 'empty domain has no score' );

// Registry.
$all = Registry::all();
ok( count( $all ) > 100, 'registry finds checks (' . count( $all ) . ')' );
$domains = array_unique( array_map( function ( $c ) { return $c::domain(); }, $all ) );
ok( 14 === count( $domains ), '14 domains' );

// A throwing check must not kill the run.
add_filter( 'bwa_checks', 'bwa_test_add_broken' );
$run = ( new Runner() )->run( array( 'checks' => array( 'env.broken', 'env.php_version' ), 'trigger' => 'cli' ) );
remove_filter( 'bwa_checks', 'bwa_test_add_broken' );
$rows = Runs::findings( $run['run_id'], array( 'limit' => 50 ) );
$by   = array_column( $rows['items'], 'status', 'check_id' );
ok( 'finished' === $run['status'] && 'error' === $by['env.broken'], 'broken check becomes error, run finishes' );

// Blocked loopback -> skipped, never critical.
$block = function () { return array( 'response' => array( 'code' => 401 ), 'headers' => array(), 'body' => '' ); };
add_filter( 'pre_http_request', $block );
$run  = ( new Runner() )->run( array( 'domains' => array( 'a11y', 'security' ), 'trigger' => 'cli' ) );
$rows = Runs::findings( $run['run_id'], array( 'limit' => 200 ) );
remove_filter( 'pre_http_request', $block );
$by = array_column( $rows['items'], null, 'check_id' );
ok( 'skipped' === $by['a11y.lang']['status'] && false !== strpos( $by['a11y.lang']['skip_reason'], '401' ), 'non-200 page check is skipped with code' );

// Stable IDs.
seed_transients();
$r1 = ( new Runner() )->run( array( 'checks' => array( 'db.expired_transients' ), 'trigger' => 'cli' ) );
$r2 = ( new Runner() )->run( array( 'checks' => array( 'db.expired_transients' ), 'trigger' => 'cli' ) );
$f1 = Runs::findings( $r1['run_id'], array() )['items'][0];
$f2 = Runs::findings( $r2['run_id'], array() )['items'][0];
ok( $f1['finding_id'] === $f2['finding_id'] && 'db.expired_transients:wp_options' === $f1['finding_id'], 'finding id deterministic' );
ok( 'bounded' === $f1['fix']['kind'], 'expired transients has bounded fix' );

// Approval gate.
$m = new Manager();
$a = $m->request( $f1['finding_id'], 'ability' );
ok( ! is_wp_error( $a ) && 'pending' === $a['state'], 'request creates pending only' );
ok( is_wp_error( $m->apply( $a['approval_id'], 'ability' ) ), 'pending cannot be applied' );
ok( true === $m->decide( $a['approval_id'], true ), 'admin approves' );
$res = $m->apply( $a['approval_id'], 'ability' );
ok( ! is_wp_error( $res ) && false === get_option( '_transient_bwat_a', false ), 'approved fix applies' );
ok( is_wp_error( $m->apply( $a['approval_id'], 'ability' ) ), 'approval cannot be used twice' );
ok( true === $m->undo( $res['fix_log_id'], 'ability' ) && 'va' === get_option( '_transient_bwat_a' ), 'undo restores rows' );
ok( is_wp_error( $m->undo( $res['fix_log_id'], 'ability' ) ), 'undo only once' );

// Site changes after approval.
$a = $m->request( $f1['finding_id'], 'ability' );
$m->decide( $a['approval_id'], true );
delete_option( '_transient_bwat_b' );
delete_option( '_transient_timeout_bwat_b' );
$res = $m->apply( $a['approval_id'], 'ability' );
ok( is_wp_error( $res ) && 'bwa_preview_changed' === $res->get_error_code(), 'changed site refuses apply' );

// Expired approval.
global $wpdb;
$a = $m->request( $f1['finding_id'], 'ability' );
$m->decide( $a['approval_id'], true );
$wpdb->update( $wpdb->prefix . 'bwa_approvals', array( 'expires_at' => '2000-01-01 00:00:00' ), array( 'approval_id' => $a['approval_id'] ) );
ok( is_wp_error( $m->apply( $a['approval_id'], 'ability' ) ), 'expired approval refused' );

// Approving needs the capability.
$a = $m->request( $f1['finding_id'], 'ability' );
wp_set_current_user( 0 );
ok( is_wp_error( $m->decide( $a['approval_id'], true ) ), 'anonymous cannot approve' );
wp_set_current_user( 1 );

// Undo cap downgrades to brief.
add_filter( 'bwa_undo_cap', '__return_zero' );
$e = $m->request( $f1['finding_id'], 'ability' );
remove_filter( 'bwa_undo_cap', '__return_zero' );
ok( is_wp_error( $e ) && 'bwa_undo_too_large' === $e->get_error_code(), 'oversize undo downgrades' );
ok( 'brief' === Runs::finding( $f1['finding_id'], $r2['run_id'] )['fix']['kind'], 'finding rewritten as brief' );

// Skipped in newer run is not "fixed".
seed_transients();
$r1 = ( new Runner() )->run( array( 'checks' => array( 'db.expired_transients' ), 'trigger' => 'cli' ) );
update_option( 'bwa_settings', array( 'disabled_checks' => array( 'db.expired_transients' ) ) );
$r2 = ( new Runner() )->run( array( 'checks' => array( 'db.expired_transients' ), 'trigger' => 'cli' ) );
delete_option( 'bwa_settings' );
$cmp = Runs::compare( $r1['run_id'], $r2['run_id'] );
ok( ! is_wp_error( $cmp ) && array() === $cmp['fixed'], 'skipped check is not reported fixed' );

// A full audit writes only plugin tables and leaves no errors.
$run  = ( new Runner() )->run( array( 'profile' => 'full', 'trigger' => 'cli' ) );
$rows = Runs::findings( $run['run_id'], array( 'status' => 'error', 'limit' => 100 ) );
foreach ( $rows['items'] as $r ) {
	echo "     error: {$r['check_id']} {$r['evidence']}\n";
}
ok( 0 === $rows['total'], 'full audit has no error findings' );

// The screens get their data in-page; REST must offer no way to approve.
$screen = \BuildWeb\Audit\Admin\Data::for_page( 'bwa-report' );
ok( 14 === count( $screen['domains'] ) && count( $screen['findings'] ) > 50, 'issues screen data' );
ok( isset( \BuildWeb\Audit\Admin\Data::for_page( 'bwa-settings' )['settings']['schedule'] ), 'settings screen data' );
$routes = array_keys( rest_get_server()->get_routes() );
ok( array() === preg_grep( '#buildweb-audit/v1/(approve|decide|reject|data)#', $routes ), 'no REST route approves or leaks nonces' );

$unworded = array_filter( array_keys( Registry::all() ), static function ( $id ) {
	return 0 !== strpos( $id, 'env.broken' ) && null === \BuildWeb\Audit\Admin\Plain::get( $id );
} );
ok( ! $unworded, 'every check has plain wording ' . implode( ' ', $unworded ) );

// Deferred heavy checks finish from cron.
$run = ( new Runner() )->run( array( 'checks' => array( 'env.php_version', 'db.orphan_tables' ), 'trigger' => 'ability', 'defer_heavy' => true ) );
ok( 'running' === $run['status'] && wp_next_scheduled( 'bwa_run_heavy', array( $run['run_id'] ) ), 'heavy checks deferred to cron' );
do_action( 'bwa_run_heavy', $run['run_id'] );
ok( 'finished' === Runs::get( $run['run_id'] )['status'], 'cron finishes the run' );

echo $GLOBALS['fails'] ? "\n{$GLOBALS['fails']} failed\n" : "\nall passed\n";
exit( $GLOBALS['fails'] ? 1 : 0 );
