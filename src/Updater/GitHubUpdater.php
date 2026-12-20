<?php
namespace BuildWeb\Audit\Updater;

defined( 'ABSPATH' ) || exit;

/** Dashboard updates from GitHub Releases. Removed from the wordpress.org build. */
final class GitHubUpdater {
	const REPO  = 'sagorahmedcom/buildweb-audit';
	const CACHE = 'bwa_release';

	public function init() {
		add_filter( 'update_plugins_github.com', array( $this, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( $this, 'details' ), 10, 3 );
	}

	/** @return array|null version, package, url, notes. */
	private function release() {
		// "Check again" on Dashboard → Updates must reach GitHub, not our cache.
		$force  = is_admin() && ! empty( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$cached = get_site_transient( self::CACHE );
		if ( ! $force && is_array( $cached ) ) {
			return $cached ? $cached : null;
		}
		$headers = array( 'Accept' => 'application/vnd.github+json' );
		if ( defined( 'BWA_GITHUB_TOKEN' ) && BWA_GITHUB_TOKEN ) {
			$headers['Authorization'] = 'Bearer ' . BWA_GITHUB_TOKEN;
		}
		$res     = wp_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => $headers,
			)
		);
		$release = array();
		if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
			$json = json_decode( wp_remote_retrieve_body( $res ), true );
			foreach ( (array) ( $json['assets'] ?? array() ) as $asset ) {
				// Only the built zip; GitHub's source archive has the wrong folder name.
				if ( 'buildweb-audit.zip' === ( $asset['name'] ?? '' ) ) {
					$release = array(
						'version' => ltrim( (string) $json['tag_name'], 'v' ),
						'package' => (string) $asset['browser_download_url'],
						'url'     => (string) $json['html_url'],
						'notes'   => (string) ( $json['body'] ?? '' ),
					);
				}
			}
		}
		// A failed lookup (rate limit, timeout) is retried sooner.
		set_site_transient( self::CACHE, $release, $release ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $release ? $release : null;
	}

	public function check( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( BWA_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = $this->release();
		if ( ! $release ) {
			return $update;
		}
		return array(
			'slug'         => 'buildweb-audit',
			'version'      => $release['version'],
			'new_version'  => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => '6.0',
			'requires_php' => '7.4',
		);
	}

	public function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || 'buildweb-audit' !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$release = $this->release();
		if ( ! $release ) {
			return $result;
		}
		return (object) array(
			'name'          => 'BuildWeb Audit',
			'slug'          => 'buildweb-audit',
			'version'       => $release['version'],
			'download_link' => $release['package'],
			'homepage'      => $release['url'],
			'sections'      => array( 'changelog' => nl2br( esc_html( $release['notes'] ) ) ),
		);
	}
}
