<?php
namespace BuildWeb\Audit\Core;

use BuildWeb\Audit\Data\Settings;

defined( 'ABSPATH' ) || exit;

/** Environment snapshot, built once per run (per request when batched). */
final class Context {
	public $wp_version;
	public $php_version;
	public $active_plugins;
	public $plugins;
	public $theme;
	public $environment;
	public $is_multisite;
	public $woocommerce;
	public $query_monitor;
	public $site_type;
	public $counts;
	public $urls;
	/** @var Fetcher */
	public $fetcher;

	public static function build( array $page_cache = array() ) {
		global $wp_version;
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$c                 = new self();
		$c->wp_version     = $wp_version;
		$c->php_version    = PHP_VERSION;
		$c->plugins        = get_plugins();
		$c->active_plugins = array_values( (array) get_option( 'active_plugins', array() ) );
		$c->theme          = wp_get_theme();
		$c->environment    = wp_get_environment_type();
		$c->is_multisite   = is_multisite();
		$c->woocommerce    = class_exists( 'WooCommerce' );
		$c->query_monitor  = class_exists( 'QM_Collectors' );

		$types        = get_post_types(
			array(
				'public'   => true,
				'_builtin' => false,
			)
		);
		$c->counts    = array(
			'posts'        => (int) wp_count_posts( 'post' )->publish,
			'pages'        => (int) wp_count_posts( 'page' )->publish,
			'comments'     => (int) wp_count_comments()->approved,
			'custom_types' => count( array_diff( $types, array( 'elementor_library', 'e-floating-buttons' ) ) ),
		);
		$c->site_type = SiteType::derive(
			$c->counts + array(
				'woocommerce' => $c->woocommerce,
				'membership'  => (bool) preg_grep( '#(memberpress|learndash|lifterlms|paid-memberships-pro|tutor|ultimate-member)#', $c->active_plugins ),
			)
		);
		$c->urls      = UrlSampler::sample( Settings::get( 'url_limit' ) );
		$c->fetcher   = new Fetcher( $page_cache );
		return $c;
	}

	/** Slugs (directory or single-file name) of active plugins. */
	public function active_slugs() {
		return array_map( array( self::class, 'slug' ), $this->active_plugins );
	}

	public static function slug( $file ) {
		return false === strpos( $file, '/' ) ? basename( $file, '.php' ) : dirname( $file );
	}

	public function has_plugin( $slug ) {
		return in_array( $slug, $this->active_slugs(), true );
	}

	public function environment_snapshot() {
		return array(
			'wp_version'     => $this->wp_version,
			'php_version'    => $this->php_version,
			'environment'    => $this->environment,
			'site_type'      => $this->site_type,
			'theme'          => $this->theme->get_stylesheet(),
			'parent_theme'   => $this->theme->get_template(),
			'active_plugins' => $this->active_slugs(),
			'installed'      => count( $this->plugins ),
			'woocommerce'    => $this->woocommerce,
			'query_monitor'  => $this->query_monitor,
			'counts'         => $this->counts,
			'sample_urls'    => $this->urls,
		);
	}

	/** Successfully fetched sample pages: url => response. */
	public function pages() {
		$pages = array();
		foreach ( $this->urls as $url ) {
			$res = $this->fetcher->get( $url );
			if ( 200 === $res['code'] ) {
				$pages[ $url ] = $res;
			}
		}
		return $pages;
	}

	public function page_failure() {
		return $this->urls ? Fetcher::reason( $this->fetcher->get( $this->urls[0] ) ) : 'no URLs to sample';
	}
}
