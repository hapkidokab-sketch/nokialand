<?php
defined( 'ABSPATH' ) || exit;

/**
 * wp nls sites
 * wp nls test <site>
 * wp nls push <product_id|all> --site=<site> [--mode=full|price|link]
 */
class NLS_CLI {

	/** List target sites. */
	public function sites() {
		$rows   = array();
		$counts = NLS_Links::count_by_site();
		foreach ( NLS_Sites::all() as $s ) {
			$rows[] = array(
				'id'      => $s['id'],
				'name'    => $s['name'],
				'type'    => $s['type'],
				'url'     => $s['url'],
				'enabled' => $s['enabled'] ? 'yes' : 'no',
				'linked'  => array_sum( $counts[ $s['id'] ] ?? array() ),
			);
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'name', 'type', 'url', 'enabled', 'linked' ) );
	}

	/**
	 * Test the connection to a site.
	 *
	 * <site>
	 * : Site id.
	 */
	public function test( $args ) {
		$site = NLS_Sites::get( $args[0] );
		if ( ! $site ) {
			WP_CLI::error( 'Unknown site.' );
		}
		try {
			WP_CLI::success( NLS_Connector::for_site( $site )->test() );
		} catch ( NLS_Exception $e ) {
			WP_CLI::error( $e->getMessage() );
		}
	}

	/**
	 * Send products to a site now (without the queue).
	 *
	 * <product>
	 * : Product id, or "all".
	 *
	 * --site=<site>
	 * : Site id.
	 *
	 * [--mode=<mode>]
	 * : full, price or link.
	 * ---
	 * default: full
	 * ---
	 */
	public function push( $args, $assoc ) {
		$site = (string) $assoc['site'];
		$mode = (string) ( $assoc['mode'] ?? 'full' );
		if ( ! NLS_Sites::get( $site ) ) {
			WP_CLI::error( 'Unknown site.' );
		}
		$ids = 'all' === $args[0]
			? wc_get_products( array( 'status' => array( 'publish', 'private' ), 'limit' => -1, 'return' => 'ids', 'type' => array( 'simple', 'variable', 'external', 'grouped' ) ) )
			: array( (int) $args[0] );
		$ok  = 0;
		foreach ( $ids as $id ) {
			$r = NLS_Sync::push( (int) $id, $site, $mode );
			$r['ok'] ? $ok++ : null;
			WP_CLI::log( sprintf( '#%d %s %s', $id, $r['ok'] ? 'OK ' : ( $r['skipped'] ? 'SKIP' : 'FAIL' ), $r['message'] ) );
		}
		WP_CLI::success( "$ok / " . count( $ids ) );
	}
}
