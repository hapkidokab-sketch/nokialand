<?php
defined( 'ABSPATH' ) || exit;

/**
 * Target site runs WooCommerce: talks to its REST API (wc/v3) with a consumer key/secret
 * made in WooCommerce > Settings > Advanced > REST API (Read/Write).
 */
class NLS_Connector_WooCommerce extends NLS_Connector {

	const BATCH = 50;

	private function api( $method, $path, $body = null, array $query = array() ) {
		$ck      = $this->site['consumer_key'];
		$cs      = $this->site['consumer_secret'];
		$headers = array();
		if ( '' === $ck || '' === $cs ) {
			throw new NLS_Exception( 'کلید API (Consumer key/secret) برای این سایت ثبت نشده.' );
		}
		if ( 'query' === $this->site['auth_method'] ) {
			$query['consumer_key']    = $ck;
			$query['consumer_secret'] = $cs;
		} else {
			$headers['Authorization'] = 'Basic ' . base64_encode( $ck . ':' . $cs );
		}
		$base = untrailingslashit( $this->site['url'] );
		$path = ltrim( $path, '/' );
		$url  = 'query' === $this->site['rest_style']
			? $base . '/?rest_route=' . rawurlencode( '/wc/v3/' . $path )
			: $base . '/wp-json/wc/v3/' . $path;
		if ( $query ) {
			$url .= ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		}
		return $this->request( $method, $url, $body, $headers );
	}

	public function test() {
		$r     = $this->api( 'GET', 'products', null, array( 'per_page' => 1, 'status' => 'any' ) );
		$total = isset( $r['headers']['x-wp-total'] ) ? (int) $r['headers']['x-wp-total'] : count( (array) $r['body'] );
		// A write check without changing anything: an empty batch needs write permission.
		$this->api( 'POST', 'products/batch', array( 'create' => array(), 'update' => array(), 'delete' => array() ) );
		return sprintf( 'اتصال برقرار است (خواندن و نوشتن). تعداد محصولات سایت مقصد: %d', $total );
	}

	public function find_by_sku( $sku ) {
		if ( '' === (string) $sku ) {
			return null;
		}
		$r = $this->api( 'GET', 'products', null, array( 'sku' => $sku, 'status' => 'any', 'per_page' => 1 ) );
		if ( empty( $r['body'][0]['id'] ) ) {
			return null;
		}
		return array(
			'remote_id'  => (string) $r['body'][0]['id'],
			'remote_url' => (string) ( $r['body'][0]['permalink'] ?? '' ),
		);
	}

	public function create( array $p ) {
		$body           = $this->body( $p, 'full', true, array() );
		$body['type']   = $p['type'];
		$body['status'] = $this->site['create_status'];
		$warnings       = array();

		try {
			$r = $this->api( 'POST', 'products', $body );
		} catch ( NLS_Exception $e ) {
			if ( empty( $body['images'] ) || ! $this->is_image_error( $e ) ) {
				throw $e;
			}
			// The target could not download our images: create without them.
			unset( $body['images'] );
			$warnings[] = 'تصاویر ارسال نشدند (سایت مقصد نتوانست آن‌ها را دانلود کند): ' . $e->getMessage();
			$r          = $this->api( 'POST', 'products', $body );
		}

		$remote_id = (string) $r['body']['id'];
		$extra     = array( 'images' => empty( $body['images'] ) ? '' : $this->images_hash( $p ) );

		if ( 'variable' === $p['type'] && $p['variations'] ) {
			list( $map, $errs ) = $this->sync_variations( $remote_id, $p, 'full', array() );
			$extra['variations'] = $map;
			$warnings            = array_merge( $warnings, $errs );
		}

		return array(
			'remote_id'  => $remote_id,
			'remote_url' => (string) ( $r['body']['permalink'] ?? '' ),
			'extra'      => $extra,
			'warnings'   => $warnings,
		);
	}

	public function update( $remote_id, array $p, $mode, array $extra ) {
		$warnings = array();
		$body     = $this->body( $p, $mode, false, $extra );
		$sent_img = ! empty( $body['images'] );

		try {
			$r = $this->api( 'PUT', 'products/' . rawurlencode( $remote_id ), $body );
		} catch ( NLS_Exception $e ) {
			if ( 404 === $e->getCode() || ( is_array( $e->data ) && 'woocommerce_rest_product_invalid_id' === ( $e->data['code'] ?? '' ) ) ) {
				throw new NLS_Exception( 'این محصول در سایت مقصد پیدا نشد (شاید حذف شده). اتصال را قطع کنید و دوباره بفرستید.', 404 );
			}
			if ( ! $sent_img || ! $this->is_image_error( $e ) ) {
				throw $e;
			}
			unset( $body['images'] );
			$sent_img   = false;
			$warnings[] = 'تصاویر به‌روز نشدند: ' . $e->getMessage();
			$r          = $this->api( 'PUT', 'products/' . rawurlencode( $remote_id ), $body );
		}

		if ( $sent_img ) {
			$extra['images'] = $this->images_hash( $p );
		}

		if ( 'variable' === $p['type'] && $p['variations'] ) {
			list( $map, $errs )  = $this->sync_variations( $remote_id, $p, $mode, (array) ( $extra['variations'] ?? array() ) );
			$extra['variations'] = $map;
			$warnings            = array_merge( $warnings, $errs );
		}

		return array(
			'remote_url' => (string) ( $r['body']['permalink'] ?? '' ),
			'extra'      => $extra,
			'warnings'   => $warnings,
		);
	}

	/** Pair local variations with the remote ones: by SKU first, then by attribute values. */
	public function link_existing( $remote_id, array $p ) {
		if ( 'variable' !== $p['type'] || ! $p['variations'] ) {
			return array();
		}
		$remote = array();
		for ( $page = 1; $page <= 10; $page++ ) {
			$r      = $this->api( 'GET', 'products/' . rawurlencode( $remote_id ) . '/variations', null, array( 'per_page' => 100, 'page' => $page ) );
			$remote = array_merge( $remote, (array) $r['body'] );
			if ( count( (array) $r['body'] ) < 100 ) {
				break;
			}
		}
		$by_sku = array();
		$by_att = array();
		foreach ( $remote as $rv ) {
			if ( ! empty( $rv['sku'] ) ) {
				$by_sku[ $rv['sku'] ] = $rv['id'];
			}
			$att = array();
			foreach ( (array) $rv['attributes'] as $a ) {
				$att[ self::norm( $a['name'] ) ] = self::norm( $a['option'] );
			}
			ksort( $att );
			$by_att[ wp_json_encode( $att ) ] = $rv['id'];
		}
		$map = array();
		foreach ( $p['variations'] as $v ) {
			if ( '' !== $v['sku'] && isset( $by_sku[ $v['sku'] ] ) ) {
				$map[ $v['id'] ] = $by_sku[ $v['sku'] ];
				continue;
			}
			$att = array();
			foreach ( $v['attributes'] as $n => $o ) {
				if ( '' !== $o ) {
					$att[ self::norm( $n ) ] = self::norm( $o );
				}
			}
			ksort( $att );
			$k = wp_json_encode( $att );
			if ( isset( $by_att[ $k ] ) ) {
				$map[ $v['id'] ] = $by_att[ $k ];
			}
		}
		return array( 'variations' => $map, 'images' => $this->images_hash( $p ) );
	}

	/* ------------------------------------------------------------------ */

	private function body( array $p, $mode, $creating, array $extra ) {
		$b = array();
		if ( 'variable' !== $p['type'] ) {
			$b['regular_price'] = (string) $p['regular_price'];
			$b['sale_price']    = (string) $p['sale_price'];
		}
		if ( $this->site['sync_stock'] ) {
			$b['manage_stock'] = (bool) $p['manage_stock'];
			if ( $p['manage_stock'] && null !== $p['stock_quantity'] ) {
				$b['stock_quantity'] = (int) $p['stock_quantity'];
			}
			if ( 'variable' !== $p['type'] || ! $p['manage_stock'] ) {
				$b['stock_status'] = $p['stock_status'];
			}
		}
		if ( 'full' !== $mode ) {
			return $b;
		}

		$b['name']              = $p['name'];
		$b['description']       = $p['description'];
		$b['short_description'] = $p['short_description'];
		$b['weight']            = $p['weight'];
		$b['dimensions']        = $p['dimensions'];
		if ( '' !== $p['sku'] ) {
			$b['sku'] = $p['sku'];
		}
		if ( $creating && '' !== $p['slug'] ) {
			$b['slug'] = $p['slug'];
		}
		$b['categories'] = array_map( function ( $id ) {
			return array( 'id' => $id );
		}, $this->category_ids( $p['categories'] ) );

		$b['attributes'] = array();
		foreach ( $p['attributes'] as $i => $a ) {
			$b['attributes'][] = array(
				'name'      => $a['name'],
				'options'   => $a['options'],
				'visible'   => $a['visible'],
				'variation' => $a['variation'],
				'position'  => $i,
			);
		}

		if ( $this->site['send_images'] && $p['images'] && ( $creating || ( $extra['images'] ?? '' ) !== $this->images_hash( $p ) ) ) {
			$b['images'] = array();
			foreach ( $p['images'] as $i => $img ) {
				$b['images'][] = array( 'src' => $img['src'], 'alt' => $img['alt'], 'position' => $i );
			}
		}
		return $b;
	}

	/** @return array [map, warnings] */
	private function sync_variations( $remote_id, array $p, $mode, array $map ) {
		$create       = array();
		$create_local = array();
		$update       = array();
		$update_local = array();
		$warnings     = array();
		$skipped      = 0;

		foreach ( $p['variations'] as $v ) {
			$linked = isset( $map[ $v['id'] ] );
			if ( ! $linked && 'full' !== $mode ) {
				$skipped++;
				continue;
			}
			$b = array(
				'regular_price' => (string) $v['regular_price'],
				'sale_price'    => (string) $v['sale_price'],
			);
			if ( $this->site['sync_stock'] ) {
				$b['manage_stock'] = (bool) $v['manage_stock'];
				if ( $v['manage_stock'] && null !== $v['stock_quantity'] ) {
					$b['stock_quantity'] = (int) $v['stock_quantity'];
				} else {
					$b['stock_status'] = $v['stock_status'];
				}
			}
			if ( 'full' === $mode ) {
				$b['status'] = 'private' === $v['status'] ? 'private' : 'publish';
				if ( '' !== $v['sku'] ) {
					$b['sku'] = $v['sku'];
				}
				$b['attributes'] = array();
				foreach ( $v['attributes'] as $name => $option ) {
					if ( '' !== $option ) {
						$b['attributes'][] = array( 'name' => $name, 'option' => $option );
					}
				}
				if ( ! $linked && $this->site['send_images'] && ! empty( $v['image']['src'] ) ) {
					$b['image'] = array( 'src' => $v['image']['src'] );
				}
			}
			if ( $linked ) {
				$b['id']        = (int) $map[ $v['id'] ];
				$update[]       = $b;
				$update_local[] = $v['id'];
			} else {
				$create[]       = $b;
				$create_local[] = $v['id'];
			}
		}

		if ( $skipped ) {
			$warnings[] = sprintf( '%d تنوع هنوز در سایت مقصد ساخته نشده؛ برای ساختنشان «ارسال کامل» بزنید.', $skipped );
		}

		$path = 'products/' . rawurlencode( $remote_id ) . '/variations/batch';
		foreach ( array_chunk( array_keys( $create ), self::BATCH ) as $chunk ) {
			$r = $this->api( 'POST', $path, array( 'create' => array_values( array_intersect_key( $create, array_flip( $chunk ) ) ) ) );
			foreach ( (array) ( $r['body']['create'] ?? array() ) as $i => $item ) {
				$local = $create_local[ $chunk[ $i ] ] ?? null;
				if ( null === $local ) {
					continue;
				}
				if ( ! empty( $item['id'] ) ) {
					$map[ $local ] = $item['id'];
				} else {
					$warnings[] = 'ساخت تنوع ' . $local . ': ' . ( $item['error']['message'] ?? 'خطای نامشخص' );
				}
			}
		}
		foreach ( array_chunk( array_keys( $update ), self::BATCH ) as $chunk ) {
			$r = $this->api( 'POST', $path, array( 'update' => array_values( array_intersect_key( $update, array_flip( $chunk ) ) ) ) );
			foreach ( (array) ( $r['body']['update'] ?? array() ) as $i => $item ) {
				$local = $update_local[ $chunk[ $i ] ] ?? null;
				if ( null !== $local && ! empty( $item['error'] ) ) {
					$warnings[] = 'به‌روزرسانی تنوع ' . $local . ': ' . ( $item['error']['message'] ?? '' );
					if ( false !== strpos( (string) ( $item['error']['code'] ?? '' ), 'invalid_id' ) ) {
						unset( $map[ $local ] ); // deleted on the target: recreate on next full send
					}
				}
			}
		}

		// Forget variations deleted locally.
		$alive = wp_list_pluck( $p['variations'], 'id' );
		foreach ( array_keys( $map ) as $local ) {
			if ( ! in_array( (int) $local, array_map( 'intval', $alive ), true ) ) {
				unset( $map[ $local ] );
			}
		}
		return array( $map, $warnings );
	}

	/** Remote category ids for the product's categories, creating missing ones (parents first). */
	private function category_ids( array $cats ) {
		$opt   = 'nls_catmap_' . $this->site['id'];
		$cache = get_option( $opt, array() );
		$ids   = array();
		foreach ( $cats as $cat ) {
			$parent = 0;
			foreach ( $cat['path'] as $node ) {
				$key = $parent . '/' . $node['slug'];
				if ( empty( $cache[ $key ] ) ) {
					$cache[ $key ] = $this->ensure_category( $node, $parent );
					update_option( $opt, $cache, false );
				}
				$parent = (int) $cache[ $key ];
			}
			if ( $parent ) {
				$ids[] = $parent;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	private function ensure_category( array $node, $parent ) {
		$r = $this->api( 'GET', 'products/categories', null, array( 'slug' => $node['slug'], 'per_page' => 10 ) );
		foreach ( (array) $r['body'] as $c ) {
			if ( ! empty( $c['id'] ) ) {
				return (int) $c['id'];
			}
		}
		$r = $this->api( 'GET', 'products/categories', null, array( 'search' => $node['name'], 'per_page' => 100 ) );
		foreach ( (array) $r['body'] as $c ) {
			if ( self::norm( $c['name'] ) === self::norm( $node['name'] ) && (int) $c['parent'] === (int) $parent ) {
				return (int) $c['id'];
			}
		}
		try {
			$r = $this->api( 'POST', 'products/categories', array(
				'name'   => $node['name'],
				'slug'   => $node['slug'],
				'parent' => (int) $parent,
			) );
			return (int) $r['body']['id'];
		} catch ( NLS_Exception $e ) {
			if ( is_array( $e->data ) && ! empty( $e->data['data']['resource_id'] ) ) {
				return (int) $e->data['data']['resource_id']; // term_exists
			}
			throw $e;
		}
	}

	private function images_hash( array $p ) {
		// Product images only: variation images are sent when a variation is created.
		return md5( wp_json_encode( $p['images'] ) );
	}

	private function is_image_error( NLS_Exception $e ) {
		$code = is_array( $e->data ) ? (string) ( $e->data['code'] ?? '' ) : '';
		return false !== strpos( $code, 'image' ) || false !== stripos( $e->getMessage(), 'image' );
	}

	private static function norm( $s ) {
		return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $s ) ) );
	}
}
