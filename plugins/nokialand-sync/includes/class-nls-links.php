<?php
defined( 'ABSPATH' ) || exit;

/**
 * Which local product is which product on which target site.
 */
class NLS_Links {

	private static function table() {
		global $wpdb;
		return $wpdb->prefix . 'nls_links';
	}

	public static function get( $product_id, $site_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product_id = %d AND site_id = %s', $product_id, $site_id ), ARRAY_A );
		return $row ? self::decode( $row ) : null;
	}

	/** @return array<string,array> keyed by site id */
	public static function for_product( $product_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product_id = %d', $product_id ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['site_id'] ] = self::decode( $row );
		}
		return $out;
	}

	/** @return array<int,array<string,array>> product_id => site_id => link */
	public static function for_products( array $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', $ids ) );
		if ( ! $ids ) {
			return array();
		}
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' WHERE product_id IN (' . implode( ',', $ids ) . ')', ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['product_id'] ][ $row['site_id'] ] = self::decode( $row );
		}
		return $out;
	}

	public static function count_by_site() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT site_id, status, COUNT(*) c FROM ' . self::table() . ' GROUP BY site_id, status', ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['site_id'] ][ $r['status'] ] = (int) $r['c'];
		}
		return $out;
	}

	public static function save( $product_id, $site_id, array $data ) {
		global $wpdb;
		$current = self::get( $product_id, $site_id );
		$row     = array_merge( $current ? $current : array(), $data );
		$fields  = array(
			'product_id' => (int) $product_id,
			'site_id'    => (string) $site_id,
			'remote_id'  => (string) ( $row['remote_id'] ?? '' ),
			'remote_url' => (string) ( $row['remote_url'] ?? '' ),
			'extra'      => wp_json_encode( $row['extra'] ?? array() ),
			'last_hash'  => (string) ( $row['last_hash'] ?? '' ),
			'status'     => (string) ( $row['status'] ?? '' ),
			'message'    => (string) ( $row['message'] ?? '' ),
			'synced_at'  => $row['synced_at'] ?? null,
		);
		// Explicit formats: WordPress maps any column called "site_id" to %d otherwise.
		// (null values are written as NULL by wpdb.)
		$formats = array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );
		if ( $current ) {
			$wpdb->update( self::table(), $fields, array( 'id' => $current['id'] ), $formats, array( '%d' ) );
		} else {
			$wpdb->insert( self::table(), $fields, $formats );
		}
	}

	public static function delete( $product_id, $site_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'product_id' => (int) $product_id, 'site_id' => (string) $site_id ), array( '%d', '%s' ) );
	}

	public static function delete_site( $site_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'site_id' => (string) $site_id ), array( '%s' ) );
	}

	public static function delete_product( $product_id ) {
		global $wpdb;
		$wpdb->delete( self::table(), array( 'product_id' => (int) $product_id ), array( '%d' ) );
	}

	private static function decode( array $row ) {
		$extra        = json_decode( (string) $row['extra'], true );
		$row['extra'] = is_array( $extra ) ? $extra : array();
		return $row;
	}
}
