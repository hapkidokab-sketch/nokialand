<?php
defined( 'ABSPATH' ) || exit;

/**
 * Watches product changes, queues jobs (Action Scheduler, bundled with WooCommerce)
 * and sends products to the target sites.
 *
 * Job modes:
 *   auto   – a linked product changed here: send what the site's "update_mode" says, only if something changed
 *   create – a newly published product (site has auto_create): link by SKU or create
 *   full   – send everything (create on the target if not linked yet)
 *   price  – send price and stock only, even if unchanged (linked products only)
 *   link   – only find the product on the target by SKU and link it; changes nothing there
 */
class NLS_Sync {

	const HOOK  = 'nls_push';
	const GROUP = 'nokialand-sync';
	const MODES = array( 'auto', 'create', 'full', 'price', 'link' );

	/** @var array<int,bool> products already handled in this request */
	private static $seen = array();

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run_job' ), 10, 3 );
		add_action( 'nls_enqueue_all', array( __CLASS__, 'enqueue_all_step' ), 10, 3 );
		add_action( 'nls_daily', function () {
			NLS_Log::prune( (int) self::settings()['log_days'] );
		} );
		add_action( 'before_delete_post', function ( $id ) {
			if ( 'product' === get_post_type( $id ) ) {
				NLS_Links::delete_product( $id );
			}
		} );

		if ( ! self::settings()['auto_sync'] ) {
			return;
		}
		add_action( 'woocommerce_new_product', array( __CLASS__, 'changed' ), 20 );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'changed' ), 20 );
		add_action( 'woocommerce_new_product_variation', array( __CLASS__, 'variation_changed' ), 20 );
		add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'variation_changed' ), 20 );
		add_action( 'woocommerce_product_set_stock', function ( $p ) {
			self::changed( $p->get_id() );
		} );
		add_action( 'woocommerce_variation_set_stock', function ( $p ) {
			self::changed( $p->get_parent_id() );
		} );
		add_action( 'woocommerce_product_set_stock_status', function ( $id ) {
			self::changed( $id );
		} );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'variation_changed' ) );
		// Price plugins and importers that write meta directly, skipping WooCommerce's save.
		add_action( 'updated_post_meta', array( __CLASS__, 'meta_changed' ), 10, 3 );
		add_action( 'added_post_meta', array( __CLASS__, 'meta_changed' ), 10, 3 );
	}

	public static function settings() {
		return wp_parse_args( (array) get_option( 'nls_settings', array() ), array(
			'auto_sync' => 1,
			'feed_key'  => '',
			'log_days'  => 30,
		) );
	}

	/* ---------------------------------------------------------------- hooks */

	public static function variation_changed( $variation_id ) {
		$parent = wp_get_post_parent_id( $variation_id );
		if ( $parent ) {
			self::changed( $parent );
		}
	}

	public static function meta_changed( $meta_id, $object_id, $key ) {
		if ( ! in_array( $key, array( '_price', '_regular_price', '_sale_price', '_stock', '_stock_status' ), true ) ) {
			return;
		}
		$type = get_post_type( $object_id );
		if ( 'product' === $type ) {
			self::changed( $object_id );
		} elseif ( 'product_variation' === $type ) {
			self::variation_changed( $object_id );
		}
	}

	public static function changed( $product_id ) {
		$product_id = (int) $product_id;
		if ( ! $product_id || isset( self::$seen[ $product_id ] ) || 'product' !== get_post_type( $product_id ) ) {
			return;
		}
		self::$seen[ $product_id ] = true;
		$sites                     = NLS_Sites::enabled();
		if ( ! $sites ) {
			return;
		}
		$links  = NLS_Links::for_product( $product_id );
		$status = get_post_status( $product_id );
		foreach ( $sites as $sid => $site ) {
			if ( isset( $links[ $sid ] ) ) {
				if ( $site['auto_sync'] ) {
					self::enqueue( $product_id, $sid, 'auto' );
				}
			} elseif ( $site['auto_create'] && 'publish' === $status ) {
				self::enqueue( $product_id, $sid, 'create' );
			}
		}
	}

	/* ---------------------------------------------------------------- queue */

	/** @return bool false if the same job is already waiting */
	public static function enqueue( $product_id, $site_id, $mode, $delay = 5 ) {
		$args = array( (int) $product_id, (string) $site_id, (string) $mode );
		if ( function_exists( 'as_schedule_single_action' ) ) {
			$pending = as_get_scheduled_actions( array(
				'hook'     => self::HOOK,
				'args'     => $args,
				'group'    => self::GROUP,
				'status'   => ActionScheduler_Store::STATUS_PENDING,
				'per_page' => 1,
			), 'ids' );
			if ( $pending ) {
				return false;
			}
			as_schedule_single_action( time() + $delay, self::HOOK, $args, self::GROUP );
			return true;
		}
		if ( wp_next_scheduled( self::HOOK, $args ) ) {
			return false;
		}
		wp_schedule_single_event( time() + $delay, self::HOOK, $args );
		return true;
	}

	/** Queue a whole catalogue for one site, 200 products per step so nothing times out. */
	public static function enqueue_all( $site_id, $mode ) {
		$args = array( (string) $site_id, (string) $mode, 0 );
		if ( function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( 'nls_enqueue_all', $args, self::GROUP );
		} else {
			wp_schedule_single_event( time(), 'nls_enqueue_all', $args );
		}
	}

	public static function enqueue_all_step( $site_id, $mode, $after_id ) {
		global $wpdb;
		$limit = 200;
		if ( in_array( $mode, array( 'price', 'auto' ), true ) ) {
			$ids = $wpdb->get_col( $wpdb->prepare(
				"SELECT product_id FROM {$wpdb->prefix}nls_links WHERE site_id = %s AND product_id > %d ORDER BY product_id LIMIT %d",
				$site_id, $after_id, $limit
			) );
		} else {
			$ids = $wpdb->get_col( $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status IN ('publish','private') AND ID > %d ORDER BY ID LIMIT %d",
				$after_id, $limit
			) );
		}
		foreach ( $ids as $i => $id ) {
			self::enqueue( (int) $id, $site_id, $mode, 5 + (int) floor( $i / 10 ) );
		}
		if ( count( $ids ) === $limit ) {
			$next = array( (string) $site_id, (string) $mode, (int) end( $ids ) );
			if ( function_exists( 'as_schedule_single_action' ) ) {
				as_schedule_single_action( time() + 30, 'nls_enqueue_all', $next, self::GROUP );
			} else {
				wp_schedule_single_event( time() + 30, 'nls_enqueue_all', $next );
			}
		}
	}

	public static function run_job( $product_id, $site_id, $mode = 'auto' ) {
		try {
			self::push( (int) $product_id, (string) $site_id, (string) $mode );
		} catch ( Throwable $e ) {
			NLS_Log::error( 'خطای پیش‌بینی‌نشده: ' . $e->getMessage(), $site_id, $product_id );
		}
	}

	/* ---------------------------------------------------------------- push */

	/**
	 * Send one product to one site now.
	 *
	 * @return array ['ok' => bool, 'skipped' => bool, 'message' => string]
	 */
	public static function push( $product_id, $site_id, $mode = 'full' ) {
		$mode = in_array( $mode, self::MODES, true ) ? $mode : 'full';
		$site = NLS_Sites::get( $site_id );
		if ( ! $site ) {
			return self::result( false, 'سایت مقصد پیدا نشد.' );
		}
		if ( ! $site['enabled'] ) {
			return self::result( false, 'سایت «' . $site['name'] . '» غیرفعال است.', true );
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || $product->is_type( 'variation' ) ) {
			return self::result( false, 'محصول پیدا نشد.' );
		}

		$link      = NLS_Links::get( $product_id, $site_id );
		$payload   = NLS_Payload::for_site( NLS_Payload::from_product( $product ), $site );
		$price_h   = NLS_Payload::hash( $payload, 'price', $site );
		$full_h    = NLS_Payload::hash( $payload, 'full', $site );
		$connector = NLS_Connector::for_site( $site );
		$label     = '«' . $product->get_name() . '» → ' . $site['name'];

		try {
			if ( ! $link || '' === $link['remote_id'] ) {
				if ( in_array( $mode, array( 'auto', 'price' ), true ) ) {
					return self::result( false, 'این محصول هنوز به سایت مقصد وصل نشده.', true );
				}
				$found = $connector->find_by_sku( $payload['sku'] );
				if ( $found ) {
					$extra = $connector->link_existing( $found['remote_id'], $payload );
					if ( 'link' === $mode ) {
						NLS_Links::save( $product_id, $site_id, array(
							'remote_id'  => $found['remote_id'],
							'remote_url' => $found['remote_url'],
							'extra'      => $extra,
							'last_hash'  => '',
							'status'     => 'ok',
							'message'    => 'با SKU وصل شد (چیزی ارسال نشد).',
							'synced_at'  => null,
						) );
						NLS_Log::info( $label . ': با SKU به محصول ' . $found['remote_id'] . ' وصل شد.', $site_id, $product_id );
						return self::result( true, 'با SKU پیدا و وصل شد.' );
					}
					$res       = $connector->update( $found['remote_id'], $payload, 'full', $extra );
					$remote_id = $found['remote_id'];
					$res['remote_url'] = $res['remote_url'] ?: $found['remote_url'];
					$done      = 'محصول موجود (با SKU) پیدا و به‌روز شد';
				} else {
					if ( 'link' === $mode ) {
						return self::result( false, 'محصولی با این SKU در سایت مقصد نیست.', true );
					}
					$res       = $connector->create( $payload );
					$remote_id = $res['remote_id'];
					$done      = 'محصول در سایت مقصد ساخته شد';
				}
				$sent = 'full';
			} else {
				if ( 'link' === $mode ) {
					return self::result( true, 'از قبل وصل است.', true );
				}
				if ( in_array( $mode, array( 'auto', 'create' ), true ) ) {
					$sent = 'full' === $site['update_mode'] ? 'full' : 'price';
				} else {
					$sent = $mode;
				}
				$prev = 'full' === $sent ? ( $link['extra']['_full'] ?? '' ) : $link['last_hash'];
				$now  = 'full' === $sent ? $full_h : $price_h;
				if ( in_array( $mode, array( 'auto', 'create' ), true ) && $prev === $now && 'error' !== $link['status'] ) {
					return self::result( true, 'تغییری برای ارسال نبود.', true );
				}
				$remote_id = $link['remote_id'];
				$res       = $connector->update( $remote_id, $payload, $sent, $link['extra'] );
				$done      = 'full' === $sent ? 'ارسال کامل انجام شد' : 'قیمت و موجودی به‌روز شد';
			}

			$extra = (array) ( $res['extra'] ?? array() );
			if ( 'full' === $sent ) {
				$extra['_full'] = $full_h;
			} elseif ( isset( $link['extra']['_full'] ) ) {
				$extra['_full'] = $link['extra']['_full'];
			}
			$warnings = (array) ( $res['warnings'] ?? array() );
			NLS_Links::save( $product_id, $site_id, array(
				'remote_id'  => (string) $remote_id,
				'remote_url' => (string) ( $res['remote_url'] ?: ( $link['remote_url'] ?? '' ) ),
				'extra'      => $extra,
				'last_hash'  => $price_h,
				'status'     => $warnings ? 'warning' : 'ok',
				'message'    => implode( ' | ', $warnings ),
				'synced_at'  => current_time( 'mysql' ),
			) );
			$msg = $done . ( $warnings ? ' (با هشدار: ' . implode( ' | ', $warnings ) . ')' : '' );
			NLS_Log::add( $warnings ? 'warning' : 'info', $label . ': ' . $msg, $site_id, $product_id );
			return self::result( true, $msg );

		} catch ( NLS_Exception $e ) {
			if ( $link ) {
				NLS_Links::save( $product_id, $site_id, array(
					'status'  => 'error',
					'message' => $e->getMessage(),
				) );
			}
			NLS_Log::error( $label . ': ' . $e->getMessage(), $site_id, $product_id );
			return self::result( false, $e->getMessage() );
		}
	}

	private static function result( $ok, $message, $skipped = false ) {
		return array( 'ok' => $ok, 'skipped' => $skipped, 'message' => $message );
	}
}
