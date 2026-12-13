<?php
defined( 'ABSPATH' ) || exit;

/**
 * Turns a WooCommerce product into one neutral array that every connector understands,
 * and applies each site's price rules to it.
 */
class NLS_Payload {

	public static function from_product( WC_Product $p ) {
		$variable = $p->is_type( 'variable' );
		$data     = array(
			'source_id'         => $p->get_id(),
			'type'              => $variable ? 'variable' : 'simple',
			'name'              => $p->get_name(),
			'slug'              => urldecode( $p->get_slug() ),
			'status'            => $p->get_status(),
			'sku'               => (string) $p->get_sku(),
			'regular_price'     => $variable ? '' : (string) $p->get_regular_price(),
			'sale_price'        => $variable ? '' : self::active_sale_price( $p ),
			'price'             => (string) $p->get_price(),
			'currency'          => get_woocommerce_currency(),
			'manage_stock'      => (bool) $p->get_manage_stock(),
			'stock_quantity'    => null === $p->get_stock_quantity() ? null : (int) $p->get_stock_quantity(),
			'stock_status'      => $p->get_stock_status(),
			'description'       => $p->get_description(),
			'short_description' => $p->get_short_description(),
			'weight'            => (string) $p->get_weight(),
			'dimensions'        => array(
				'length' => (string) $p->get_length(),
				'width'  => (string) $p->get_width(),
				'height' => (string) $p->get_height(),
			),
			'categories'        => self::categories( $p->get_category_ids() ),
			'tags'              => self::term_names( $p->get_tag_ids(), 'product_tag' ),
			'images'            => self::images( $p ),
			'attributes'        => self::attributes( $p ),
			'variations'        => array(),
			'permalink'         => get_permalink( $p->get_id() ),
			'modified'          => $p->get_date_modified() ? $p->get_date_modified()->date( 'c' ) : '',
		);

		if ( $variable ) {
			$parent_attrs = $p->get_attributes();
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v instanceof WC_Product_Variation || 'trash' === $v->get_status() ) {
					continue;
				}
				$own                  = (int) $v->get_image_id( 'edit' );
				$img                  = $own && $own !== (int) $p->get_image_id() ? self::image( $own ) : null;
				$data['variations'][] = array(
					'id'             => $v->get_id(),
					'sku'            => (string) $v->get_sku( 'edit' ),
					'status'         => $v->get_status(),
					'regular_price'  => (string) $v->get_regular_price(),
					'sale_price'     => self::active_sale_price( $v ),
					'price'          => (string) $v->get_price(),
					'manage_stock'   => true === $v->get_manage_stock( 'edit' ),
					'stock_quantity' => null === $v->get_stock_quantity() ? null : (int) $v->get_stock_quantity(),
					'stock_status'   => $v->get_stock_status(),
					'attributes'     => self::variation_attributes( $v, $parent_attrs ),
					'image'          => $img,
				);
			}
		}

		return apply_filters( 'nls_payload', $data, $p );
	}

	/** Sale price only when the sale is running now (scheduled sales are re-sent when they start). */
	private static function active_sale_price( WC_Product $p ) {
		return $p->is_on_sale( 'edit' ) ? (string) $p->get_sale_price( 'edit' ) : '';
	}

	private static function categories( array $ids ) {
		$out = array();
		foreach ( $ids as $id ) {
			$term = get_term( $id, 'product_cat' );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$path = array();
			foreach ( array_reverse( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) ) as $aid ) {
				$a = get_term( $aid, 'product_cat' );
				if ( $a && ! is_wp_error( $a ) ) {
					$path[] = array( 'name' => $a->name, 'slug' => urldecode( $a->slug ) );
				}
			}
			$path[] = array( 'name' => $term->name, 'slug' => urldecode( $term->slug ) );
			$out[]  = array(
				'name' => $term->name,
				'slug' => urldecode( $term->slug ),
				'path' => $path,
			);
		}
		return $out;
	}

	private static function term_names( array $ids, $tax ) {
		$out = array();
		foreach ( $ids as $id ) {
			$t = get_term( $id, $tax );
			if ( $t && ! is_wp_error( $t ) ) {
				$out[] = $t->name;
			}
		}
		return $out;
	}

	private static function image( $id ) {
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return null;
		}
		return array(
			'src' => $url,
			'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	private static function images( WC_Product $p ) {
		$out = array();
		$ids = array_merge( array( $p->get_image_id() ), $p->get_gallery_image_ids() );
		foreach ( array_unique( array_filter( $ids ) ) as $id ) {
			$img = self::image( $id );
			if ( $img ) {
				$out[] = $img;
			}
		}
		return $out;
	}

	private static function attributes( WC_Product $p ) {
		$out = array();
		foreach ( $p->get_attributes() as $attr ) {
			if ( ! $attr instanceof WC_Product_Attribute ) {
				continue;
			}
			if ( $attr->is_taxonomy() ) {
				$terms   = $attr->get_terms();
				$options = $terms ? wp_list_pluck( $terms, 'name' ) : array();
				$name    = wc_attribute_label( $attr->get_name() );
			} else {
				$options = $attr->get_options();
				$name    = $attr->get_name();
			}
			$out[] = array(
				'name'      => $name,
				'options'   => array_values( array_map( 'strval', $options ) ),
				'visible'   => (bool) $attr->get_visible(),
				'variation' => (bool) $attr->get_variation(),
			);
		}
		return $out;
	}

	/** @return array<string,string> label => option ('' means "any") */
	private static function variation_attributes( WC_Product_Variation $v, array $parent_attrs ) {
		$out = array();
		foreach ( $v->get_attributes( 'edit' ) as $key => $value ) {
			if ( 0 === strpos( $key, 'pa_' ) ) {
				$label = wc_attribute_label( $key );
				$term  = '' !== $value ? get_term_by( 'slug', $value, $key ) : null;
				$value = $term ? $term->name : (string) $value;
			} else {
				$label = isset( $parent_attrs[ $key ] ) ? $parent_attrs[ $key ]->get_name() : $key;
			}
			$out[ $label ] = (string) $value;
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */

	/** Copy of the payload with the site's price rules applied. */
	public static function for_site( array $data, array $site ) {
		$rules = $site['rules'];
		foreach ( array( 'regular_price', 'sale_price', 'price' ) as $k ) {
			$data[ $k ] = self::price( $data[ $k ], $rules );
		}
		$data = self::fix_sale( $data );
		foreach ( $data['variations'] as $i => $v ) {
			foreach ( array( 'regular_price', 'sale_price', 'price' ) as $k ) {
				$v[ $k ] = self::price( $v[ $k ], $rules );
			}
			$data['variations'][ $i ] = self::fix_sale( $v );
		}
		return apply_filters( 'nls_payload_for_site', $data, $site );
	}

	/** A sale price that is not below the regular price after rounding is dropped. */
	private static function fix_sale( array $d ) {
		if ( '' !== $d['sale_price'] && '' !== $d['regular_price'] && (float) $d['sale_price'] >= (float) $d['regular_price'] ) {
			$d['sale_price'] = '';
		}
		return $d;
	}

	public static function price( $price, array $rules ) {
		if ( '' === $price || null === $price || ! is_numeric( $price ) ) {
			return '';
		}
		$v = (float) $price * ( (float) $rules['multiplier'] ?: 1 );
		$v = $v * ( 1 + (float) $rules['percent'] / 100 ) + (float) $rules['fixed'];
		$step = (float) $rules['round_to'];
		if ( $step > 0 ) {
			$q = round( $v / $step, 6 );
			switch ( $rules['round_mode'] ) {
				case 'up':
					$q = ceil( $q );
					break;
				case 'down':
					$q = floor( $q );
					break;
				default:
					$q = round( $q );
			}
			$v = $q * $step;
		}
		$v = max( 0, $v );
		return wc_format_decimal( $v, wc_get_price_decimals() );
	}

	/* ------------------------------------------------------------------ */

	/** Fingerprint of what a given update mode would send; equal hash = nothing to send. */
	public static function hash( array $data, $mode, array $site ) {
		if ( 'full' === $mode ) {
			unset( $data['modified'] );
			$subset = $data;
		} else {
			$keys   = array( 'regular_price', 'sale_price' );
			if ( ! empty( $site['sync_stock'] ) ) {
				$keys = array_merge( $keys, array( 'manage_stock', 'stock_quantity', 'stock_status' ) );
			}
			$subset = array( 'p' => array_intersect_key( $data, array_flip( $keys ) ), 'v' => array() );
			foreach ( $data['variations'] as $v ) {
				$subset['v'][ $v['id'] ] = array_intersect_key( $v, array_flip( $keys ) );
			}
		}
		return $mode . ':' . md5( wp_json_encode( $subset ) );
	}
}
