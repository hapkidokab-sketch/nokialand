<?php
defined( 'ABSPATH' ) || exit;

class NLS_Log {

	public static function add( $level, $message, $site_id = '', $product_id = 0 ) {
		global $wpdb;
		$wpdb->insert( $wpdb->prefix . 'nls_log', array(
			'created_at' => current_time( 'mysql' ),
			'level'      => $level,
			'site_id'    => (string) $site_id,
			'product_id' => (int) $product_id,
			'message'    => mb_substr( (string) $message, 0, 2000 ),
		), array( '%s', '%s', '%s', '%d', '%s' ) );
	}

	public static function info( $m, $s = '', $p = 0 ) {
		self::add( 'info', $m, $s, $p );
	}

	public static function error( $m, $s = '', $p = 0 ) {
		self::add( 'error', $m, $s, $p );
	}

	public static function latest( $limit = 300, $level = '', $site_id = '' ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( $level ) {
			$where[] = 'level = %s';
			$args[]  = $level;
		}
		if ( $site_id ) {
			$where[] = 'site_id = %s';
			$args[]  = $site_id;
		}
		$args[] = (int) $limit;
		$sql    = "SELECT * FROM {$wpdb->prefix}nls_log WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT %d';
		return $wpdb->get_results( $wpdb->prepare( $sql, $args ), ARRAY_A );
	}

	public static function prune( $days ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}nls_log WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS * max( 1, (int) $days ) ) ) );
	}

	public static function clear() {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}nls_log" );
	}
}
