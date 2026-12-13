<?php
defined( 'ABSPATH' ) || exit;

/**
 * Target sites, stored in the option nls_sites (not autoloaded). Secrets are encrypted.
 */
class NLS_Sites {

	const OPTION = 'nls_sites';

	/** Secret fields per connector type. */
	const SECRETS = array( 'consumer_key', 'consumer_secret', 'token', 'secret' );

	public static function defaults() {
		return array(
			'id'            => '',
			'name'          => '',
			'type'          => 'woocommerce', // woocommerce | generic
			'url'           => '',
			'enabled'       => 1,
			'auto_sync'     => 1,             // push changes of linked products automatically
			'auto_create'   => 0,             // send newly published products automatically
			'update_mode'   => 'price_stock', // what automatic updates send: price_stock | full
			'sync_stock'    => 1,
			'send_images'   => 1,
			'create_status' => 'draft',       // status of products created on the target site
			'rest_style'    => 'pretty',      // pretty (/wp-json/) | query (?rest_route=)
			'auth_method'   => 'header',      // header | query
			'endpoint'      => '',            // generic: receiver URL
			'rules'         => array(
				'multiplier' => 1,
				'percent'    => 0,
				'fixed'      => 0,
				'round_to'   => 0,
				'round_mode' => 'nearest',
			),
			'consumer_key'    => '',
			'consumer_secret' => '',
			'token'           => '',
			'secret'          => '',
		);
	}

	/** @return array<string,array> raw (secrets still encrypted) */
	private static function raw() {
		$sites = get_option( self::OPTION, array() );
		return is_array( $sites ) ? $sites : array();
	}

	/** @var array|null */
	private static $cache = null;

	/** All sites, secrets decrypted. */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$out = array();
		foreach ( self::raw() as $id => $site ) {
			$out[ $id ] = self::decode( $site );
		}
		return self::$cache = $out;
	}

	public static function enabled() {
		return array_filter( self::all(), function ( $s ) {
			return ! empty( $s['enabled'] );
		} );
	}

	public static function get( $id ) {
		$all = self::all();
		return $all[ $id ] ?? null;
	}

	private static function decode( array $site ) {
		$site          = array_merge( self::defaults(), $site );
		$site['rules'] = array_merge( self::defaults()['rules'], (array) $site['rules'] );
		foreach ( self::SECRETS as $k ) {
			$site[ $k ] = NLS_Crypto::decrypt( $site[ $k ] );
		}
		return $site;
	}

	/**
	 * Save a site. Empty secret fields keep the stored value.
	 *
	 * @return string site id
	 */
	public static function save( array $input ) {
		$raw = self::raw();
		$id  = isset( $input['id'] ) ? sanitize_key( $input['id'] ) : '';
		if ( '' === $id || ! isset( $raw[ $id ] ) ) {
			$id = 's' . substr( md5( uniqid( '', true ) ), 0, 8 );
		}
		$old  = isset( $raw[ $id ] ) ? $raw[ $id ] : array();
		$d    = self::defaults();
		$site = array(
			'id'            => $id,
			'name'          => sanitize_text_field( $input['name'] ?? '' ),
			'type'          => in_array( $input['type'] ?? '', array( 'woocommerce', 'generic' ), true ) ? $input['type'] : 'woocommerce',
			'url'           => esc_url_raw( untrailingslashit( trim( $input['url'] ?? '' ) ) ),
			'enabled'       => empty( $input['enabled'] ) ? 0 : 1,
			'auto_sync'     => empty( $input['auto_sync'] ) ? 0 : 1,
			'auto_create'   => empty( $input['auto_create'] ) ? 0 : 1,
			'update_mode'   => ( $input['update_mode'] ?? '' ) === 'full' ? 'full' : 'price_stock',
			'sync_stock'    => empty( $input['sync_stock'] ) ? 0 : 1,
			'send_images'   => empty( $input['send_images'] ) ? 0 : 1,
			'create_status' => in_array( $input['create_status'] ?? '', array( 'draft', 'publish', 'pending', 'private' ), true ) ? $input['create_status'] : 'draft',
			'rest_style'    => ( $input['rest_style'] ?? '' ) === 'query' ? 'query' : 'pretty',
			'auth_method'   => ( $input['auth_method'] ?? '' ) === 'query' ? 'query' : 'header',
			'endpoint'      => esc_url_raw( trim( $input['endpoint'] ?? '' ) ),
			'rules'         => array(
				'multiplier' => self::num( $input['rules']['multiplier'] ?? 1, 1 ),
				'percent'    => self::num( $input['rules']['percent'] ?? 0, 0 ),
				'fixed'      => self::num( $input['rules']['fixed'] ?? 0, 0 ),
				'round_to'   => abs( self::num( $input['rules']['round_to'] ?? 0, 0 ) ),
				'round_mode' => in_array( $input['rules']['round_mode'] ?? '', array( 'nearest', 'up', 'down' ), true ) ? $input['rules']['round_mode'] : 'nearest',
			),
		);
		if ( '' === $site['name'] ) {
			$site['name'] = wp_parse_url( $site['url'], PHP_URL_HOST ) ?: $id;
		}
		foreach ( self::SECRETS as $k ) {
			$val        = isset( $input[ $k ] ) ? trim( wp_unslash( $input[ $k ] ) ) : '';
			$site[ $k ] = '' !== $val ? NLS_Crypto::encrypt( $val ) : ( $old[ $k ] ?? $d[ $k ] );
		}
		$raw[ $id ] = $site;
		update_option( self::OPTION, $raw, false );
		self::$cache = null;
		delete_option( 'nls_catmap_' . $id ); // the category map may be stale after editing
		return $id;
	}

	public static function delete( $id ) {
		$raw = self::raw();
		unset( $raw[ $id ] );
		update_option( self::OPTION, $raw, false );
		self::$cache = null;
		delete_option( 'nls_catmap_' . $id );
		NLS_Links::delete_site( $id );
	}

	private static function num( $v, $default ) {
		$v = str_replace( array( ',', '٬', '،' ), '', (string) $v );
		$v = strtr( $v, array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٫' => '.' ) );
		return is_numeric( $v ) ? (float) $v : (float) $default;
	}
}
