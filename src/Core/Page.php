<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class Page {
	public $url;
	public $headers;
	public $body;
	/** @var \DOMXPath */
	public $xpath;

	public function __construct( $url, array $res ) {
		$this->url     = $url;
		$this->headers = $res['headers'];
		$this->body    = $res['body'];
		$dom           = new \DOMDocument();
		$prev          = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . ( '' === $res['body'] ? '<html></html>' : $res['body'] ) );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$this->xpath = new \DOMXPath( $dom );
	}

	public function all( $query ) {
		return iterator_to_array( $this->xpath->query( $query ) );
	}

	public function count( $query ) {
		return $this->xpath->query( $query )->length;
	}

	public function header( $name ) {
		$v = $this->headers[ $name ] ?? '';
		return is_array( $v ) ? implode( ', ', $v ) : (string) $v;
	}

	/** External hosts referenced by scripts, styles and frames. */
	public function external_hosts() {
		$own   = wp_parse_url( home_url(), PHP_URL_HOST );
		$hosts = array();
		foreach ( $this->all( '//script[@src]/@src|//link[@rel="stylesheet"]/@href|//iframe[@src]/@src' ) as $a ) {
			$host = wp_parse_url( $a->value, PHP_URL_HOST );
			if ( $host && $host !== $own ) {
				$hosts[ $host ] = true;
			}
		}
		return array_keys( $hosts );
	}
}
