<?php
/**
 * Plugin Name:       BuildWeb Audit
 * Description:       Audits a WordPress site across 14 domains and lets an AI agent apply fixes that you approve.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Sagor Ahmed
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       buildweb-audit
 * Domain Path:       /languages
 * Update URI:        https://github.com/sagorahmedcom/buildweb-audit
 *
 * @package BuildWeb\Audit
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'BWA_VERSION' ) ) {
	return;
}

define( 'BWA_VERSION', '0.1.0' );
define( 'BWA_FILE', __FILE__ );
define( 'BWA_DIR', plugin_dir_path( __FILE__ ) );

spl_autoload_register(
	static function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'BuildWeb\\Audit\\' ) ) {
			return;
		}
		$file = BWA_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, 15 ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook( __FILE__, array( 'BuildWeb\\Audit\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BuildWeb\\Audit\\Plugin', 'deactivate' ) );

BuildWeb\Audit\Plugin::boot();
