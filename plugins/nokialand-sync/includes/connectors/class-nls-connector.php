<?php
defined( 'ABSPATH' ) || exit;

/**
 * A way of talking to one target site.
 *
 * Every method throws NLS_Exception on failure.
 * "extra" is connector-owned state kept with the link (e.g. variation id map).
 */
abstract class NLS_Connector {

	/** @var array */
	protected $site;

	public function __construct( array $site ) {
		$this->site = $site;
	}

	public static function for_site( array $site ) {
		$class = 'generic' === $site['type'] ? 'NLS_Connector_Generic' : 'NLS_Connector_WooCommerce';
		$class = apply_filters( 'nls_connector_class', $class, $site );
		return new $class( $site );
	}

	/** @return string human readable success message */
	abstract public function test();

	/** @return array|null ['remote_id' => , 'remote_url' => ] */
	abstract public function find_by_sku( $sku );

	/** @return array ['remote_id', 'remote_url', 'extra', 'warnings' => string[]] */
	abstract public function create( array $payload );

	/**
	 * @param string $mode full | price
	 * @return array ['remote_url', 'extra', 'warnings' => string[]]
	 */
	abstract public function update( $remote_id, array $payload, $mode, array $extra );

	/** Called once when a local product is attached to an existing remote one. @return array extra */
	public function link_existing( $remote_id, array $payload ) {
		return array();
	}

	/** Decodes a JSON HTTP response or throws. */
	protected function request( $method, $url, $body = null, array $headers = array() ) {
		$args = array(
			'method'  => $method,
			'timeout' => (int) apply_filters( 'nls_http_timeout', 60 ),
			'headers' => array_merge( array(
				'Accept'     => 'application/json',
				'User-Agent' => 'NokialandSync/' . NLS_VERSION . '; ' . home_url(),
			), $headers ),
		);
		if ( null !== $body ) {
			$args['body']                    = is_string( $body ) ? $body : wp_json_encode( $body );
			$args['headers']['Content-Type'] = 'application/json; charset=utf-8';
		}
		$res = wp_remote_request( $url, $args );
		if ( is_wp_error( $res ) ) {
			throw new NLS_Exception( 'اتصال برقرار نشد: ' . $res->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$raw  = (string) wp_remote_retrieve_body( $res );
		// Some hosts print a BOM or notices before the JSON.
		$json = json_decode( $raw, true );
		if ( null === $json && preg_match( '/[\{\[].*$/s', $raw, $m ) ) {
			$json = json_decode( $m[0], true );
		}
		if ( $code >= 400 || ( null === $json && '' !== trim( $raw ) ) ) {
			if ( is_array( $json ) && isset( $json['message'] ) ) {
				$msg = $json['message'];
			} elseif ( is_array( $json ) && isset( $json['error'] ) ) {
				$msg = is_string( $json['error'] ) ? $json['error'] : wp_json_encode( $json['error'] );
			} else {
				$msg = mb_substr( trim( wp_strip_all_tags( $raw ) ), 0, 300 );
				if ( $code < 400 ) {
					$msg = 'پاسخ JSON نبود: ' . $msg;
				}
			}
			throw new NLS_Exception( "HTTP $code: $msg", $code, $json );
		}
		return array(
			'code'    => $code,
			'body'    => $json,
			'headers' => wp_remote_retrieve_headers( $res ),
		);
	}
}
