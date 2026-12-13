<?php
defined( 'ABSPATH' ) || exit;

/**
 * Read-only product feed of this site, for target sites that prefer to pull:
 *   GET /wp-json/nls/v1/products?page=1&per_page=50&modified_after=2026-01-01T00:00:00&site=<site id>
 *   GET /wp-json/nls/v1/products/<id>
 * Key in header "X-NLS-Key" or ?key=. With &site=<id> that site's price rules are applied.
 */
class NLS_REST {

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route( 'nls/v1', '/products', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'list_products' ),
			'permission_callback' => array( __CLASS__, 'auth' ),
		) );
		register_rest_route( 'nls/v1', '/products/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( __CLASS__, 'get_product' ),
			'permission_callback' => array( __CLASS__, 'auth' ),
		) );
	}

	public static function auth( WP_REST_Request $r ) {
		$key  = (string) NLS_Sync::settings()['feed_key'];
		$sent = (string) ( $r->get_header( 'x_nls_key' ) ?: $r->get_param( 'key' ) );
		if ( '' === $key || '' === $sent || ! hash_equals( $key, $sent ) ) {
			return new WP_Error( 'nls_forbidden', 'کلید فید نامعتبر است.', array( 'status' => 401 ) );
		}
		return true;
	}

	private static function shape( WC_Product $p, WP_REST_Request $r ) {
		$data = NLS_Payload::from_product( $p );
		$sid  = sanitize_key( (string) $r->get_param( 'site' ) );
		if ( $sid && ( $site = NLS_Sites::get( $sid ) ) ) {
			$data = NLS_Payload::for_site( $data, $site );
		}
		return $data;
	}

	public static function list_products( WP_REST_Request $r ) {
		$per  = min( 100, max( 1, (int) ( $r->get_param( 'per_page' ) ?: 50 ) ) );
		$page = max( 1, (int) ( $r->get_param( 'page' ) ?: 1 ) );
		$args = array(
			'status'   => array( 'publish' ),
			'type'     => array( 'simple', 'variable', 'external', 'grouped' ),
			'limit'    => $per,
			'page'     => $page,
			'orderby'  => 'ID',
			'order'    => 'ASC',
			'paginate' => true,
		);
		$after = (string) $r->get_param( 'modified_after' );
		if ( $after && strtotime( $after ) ) {
			$args['date_modified'] = '>' . strtotime( $after );
		}
		$res   = wc_get_products( $args );
		$items = array();
		foreach ( $res->products as $p ) {
			$items[] = self::shape( $p, $r );
		}
		return rest_ensure_response( array(
			'page'        => $page,
			'per_page'    => $per,
			'total'       => (int) $res->total,
			'total_pages' => (int) $res->max_num_pages,
			'items'       => $items,
		) );
	}

	public static function get_product( WP_REST_Request $r ) {
		$p = wc_get_product( (int) $r['id'] );
		if ( ! $p || $p->is_type( 'variation' ) || 'publish' !== $p->get_status() ) {
			return new WP_Error( 'nls_not_found', 'محصول پیدا نشد.', array( 'status' => 404 ) );
		}
		return rest_ensure_response( self::shape( $p, $r ) );
	}
}
