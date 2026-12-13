<?php
/**
 * Nokialand Sync — receiver for custom-coded (non-WordPress) sites.
 *
 * Put this one file on the target site (e.g. https://example.com/nls-receiver.php),
 * fill in the CONFIG below, and enter its URL + the same secret in the plugin
 * (site type: "سایت کدنویسی‌شده"). Needs PHP 7.4+ with PDO.
 *
 * It writes straight into the site's products table. If the site's logic is more than
 * one table (prices in another table, cache to clear, ...), write the function
 * nls_custom_upsert() in nls-receiver-custom.php next to this file (see the bottom).
 */

$CONFIG = array(
	// Same value as "کلید امضا (secret)" in the plugin. Required.
	'secret'       => 'CHANGE_ME',
	// Optional: if set, requests must also carry "Authorization: Bearer <token>".
	'token'        => '',

	'db'           => array(
		'dsn'  => 'mysql:host=localhost;dbname=DATABASE;charset=utf8mb4',
		'user' => 'DB_USER',
		'pass' => 'DB_PASS',
	),

	'table'        => 'products',  // products table
	'id_column'    => 'id',        // primary key
	'sku_column'   => 'sku',       // column holding the same code as the WooCommerce SKU (used to find products)

	// Our field => your column. Leave a column '' to skip that field.
	'columns'      => array(
		'name'              => 'title',
		'regular_price'     => 'price',
		'sale_price'        => 'discount_price',
		'stock_quantity'    => 'stock',
		'in_stock'          => 'available',   // 1 / 0
		'description'       => 'description',
		'short_description' => '',
		'image'             => 'image_url',   // URL of the main image (hot-linked from the source site)
		'category'          => '',            // name of the first category
		'source_id'         => '',            // WooCommerce product id, if you want to keep it
	),

	// Prices: the plugin already applies the price rule; this only converts the format.
	'price_divisor' => 1,           // e.g. 10 if the source sends rial and the column is toman
	'empty_sale'    => null,        // value to store when there is no sale price: null, 0 or ''

	'allow_insert'  => true,        // create products that do not exist yet ("ارسال کامل")
	'insert_extra'  => array(),     // fixed values for new rows, e.g. array('status' => 0)
	// Variable products: each variation with its own SKU becomes / updates its own row.
	'variations_as_rows' => true,

	'product_url'   => 'https://example.com/product/{id}', // shown as link in the plugin ({id}, {sku})
	'max_skew'      => 300,         // seconds; rejects old (replayed) requests
);

/* ======================================================================== */

header( 'Content-Type: application/json; charset=utf-8' );

function nls_out( array $data, $code = 200 ) {
	http_response_code( $code );
	echo json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

function nls_fail( $msg, $code = 400 ) {
	nls_out( array( 'ok' => false, 'error' => $msg ), $code );
}

if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
	nls_fail( 'POST only', 405 );
}
if ( 'CHANGE_ME' === $CONFIG['secret'] || strlen( $CONFIG['secret'] ) < 16 ) {
	nls_fail( 'receiver: secret is not configured', 500 );
}

$body = file_get_contents( 'php://input' );
$ts   = $_SERVER['HTTP_X_NLS_TIMESTAMP'] ?? '';
$sig  = $_SERVER['HTTP_X_NLS_SIGNATURE'] ?? '';
if ( ! ctype_digit( (string) $ts ) || abs( time() - (int) $ts ) > $CONFIG['max_skew'] ) {
	nls_fail( 'timestamp missing or too old (check the server clock)', 401 );
}
if ( ! hash_equals( hash_hmac( 'sha256', $ts . '.' . $body, $CONFIG['secret'] ), (string) $sig ) ) {
	nls_fail( 'bad signature (secret mismatch)', 401 );
}
if ( '' !== $CONFIG['token'] ) {
	$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '' );
	if ( ! hash_equals( 'Bearer ' . $CONFIG['token'], $auth ) ) {
		nls_fail( 'bad token', 401 );
	}
}

$req = json_decode( $body, true );
if ( ! is_array( $req ) || empty( $req['action'] ) ) {
	nls_fail( 'bad JSON' );
}

if ( is_file( __DIR__ . '/nls-receiver-custom.php' ) ) {
	require __DIR__ . '/nls-receiver-custom.php';
}

try {
	$pdo = new PDO( $CONFIG['db']['dsn'], $CONFIG['db']['user'], $CONFIG['db']['pass'], array(
		PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	) );
} catch ( Exception $e ) {
	nls_fail( 'database connection failed', 500 );
}

function nls_q( $name ) {
	return '`' . str_replace( '`', '``', $name ) . '`';
}

function nls_url( array $c, $id, $sku ) {
	return str_replace( array( '{id}', '{sku}' ), array( rawurlencode( (string) $id ), rawurlencode( (string) $sku ) ), $c['product_url'] );
}

function nls_find( PDO $pdo, array $c, $column, $value ) {
	if ( '' === (string) $value || '' === $column ) {
		return null;
	}
	$st = $pdo->prepare( 'SELECT ' . nls_q( $c['id_column'] ) . ' AS id FROM ' . nls_q( $c['table'] ) . ' WHERE ' . nls_q( $column ) . ' = ? LIMIT 1' );
	$st->execute( array( $value ) );
	$row = $st->fetch();
	return $row ? (string) $row['id'] : null;
}

function nls_price( array $c, $v, $is_sale = false ) {
	if ( '' === $v || null === $v ) {
		return $is_sale ? $c['empty_sale'] : null;
	}
	return round( (float) $v / ( (float) $c['price_divisor'] ?: 1 ), 2 );
}

/** Column values for one item (a product or a variation). */
function nls_values( array $c, array $item, array $product, $mode, $sync_stock ) {
	$map = $c['columns'];
	$v   = array();
	$set = function ( $field, $value ) use ( &$v, $map ) {
		if ( ! empty( $map[ $field ] ) ) {
			$v[ $map[ $field ] ] = $value;
		}
	};
	$set( 'regular_price', nls_price( $c, $item['regular_price'] ?? '' ) );
	$set( 'sale_price', nls_price( $c, $item['sale_price'] ?? '', true ) );
	if ( $sync_stock ) {
		$set( 'stock_quantity', isset( $item['stock_quantity'] ) ? (int) $item['stock_quantity'] : null );
		$set( 'in_stock', 'outofstock' === ( $item['stock_status'] ?? 'instock' ) ? 0 : 1 );
	}
	if ( 'full' === $mode ) {
		$name = $product['name'];
		if ( $item !== $product && ! empty( $item['attributes'] ) ) {
			$name .= ' - ' . implode( ' / ', array_filter( $item['attributes'] ) );
		}
		$set( 'name', $name );
		$set( 'description', $product['description'] ?? '' );
		$set( 'short_description', $product['short_description'] ?? '' );
		$img = $item['image']['src'] ?? ( $product['images'][0]['src'] ?? '' );
		$set( 'image', $img );
		$set( 'category', $product['categories'][0]['name'] ?? '' );
		$set( 'source_id', $item['id'] ?? $product['source_id'] );
		if ( ! empty( $map['sku'] ) ) {
			$set( 'sku', $item['sku'] ?? '' );
		}
	}
	return $v;
}

function nls_write( PDO $pdo, array $c, $id, array $values, $sku, $create ) {
	if ( null !== $id ) {
		if ( $values ) {
			$sets = array();
			foreach ( array_keys( $values ) as $col ) {
				$sets[] = nls_q( $col ) . ' = ?';
			}
			$st = $pdo->prepare( 'UPDATE ' . nls_q( $c['table'] ) . ' SET ' . implode( ', ', $sets ) . ' WHERE ' . nls_q( $c['id_column'] ) . ' = ?' );
			$st->execute( array_merge( array_values( $values ), array( $id ) ) );
		}
		return $id;
	}
	if ( ! $create || ! $c['allow_insert'] ) {
		return null;
	}
	$values = array_merge( $c['insert_extra'], $values );
	if ( '' !== (string) $sku ) {
		$values[ $c['sku_column'] ] = $sku;
	}
	$cols = array_map( 'nls_q', array_keys( $values ) );
	$st   = $pdo->prepare( 'INSERT INTO ' . nls_q( $c['table'] ) . ' (' . implode( ', ', $cols ) . ') VALUES (' . implode( ', ', array_fill( 0, count( $values ), '?' ) ) . ')' );
	$st->execute( array_values( $values ) );
	return (string) $pdo->lastInsertId();
}

$data = (array) ( $req['data'] ?? array() );

try {
	switch ( $req['action'] ) {

		case 'ping':
			$pdo->query( 'SELECT 1 FROM ' . nls_q( $CONFIG['table'] ) . ' LIMIT 1' );
			nls_out( array( 'ok' => true, 'message' => 'receiver ready, table ' . $CONFIG['table'] . ' found' ) );

		case 'find':
			$id = nls_find( $pdo, $CONFIG, $CONFIG['sku_column'], $data['sku'] ?? '' );
			nls_out( array( 'ok' => true, 'remote_id' => $id, 'remote_url' => $id ? nls_url( $CONFIG, $id, $data['sku'] ) : '' ) );

		case 'upsert':
			$p          = (array) ( $data['product'] ?? array() );
			$mode       = 'full' === ( $data['mode'] ?? '' ) ? 'full' : 'price';
			$create     = ! empty( $data['create'] ) || 'full' === $mode;
			$sync_stock = ! empty( $data['options']['sync_stock'] );

			if ( function_exists( 'nls_custom_upsert' ) ) {
				nls_out( array_merge( array( 'ok' => true ), (array) nls_custom_upsert( $pdo, $CONFIG, $data ) ) );
			}

			$pdo->beginTransaction();
			$warnings = array();
			$id       = ! empty( $data['remote_id'] ) ? (string) $data['remote_id'] : nls_find( $pdo, $CONFIG, $CONFIG['sku_column'], $p['sku'] ?? '' );
			if ( null !== $id && null === nls_find( $pdo, $CONFIG, $CONFIG['id_column'], $id ) ) {
				$pdo->rollBack();
				nls_fail( 'product ' . $id . ' not found on this site', 404 );
			}

			$var_map = (array) ( $data['variations'] ?? array() );
			if ( 'variable' === ( $p['type'] ?? '' ) && $CONFIG['variations_as_rows'] && ! empty( $p['variations'] ) ) {
				// The parent row (if any) gets name/description; each variation its own row.
				$id = nls_write( $pdo, $CONFIG, $id, 'full' === $mode ? nls_values( $CONFIG, $p, $p, $mode, false ) : array(), $p['sku'] ?? '', $create && '' !== ( $p['sku'] ?? '' ) );
				foreach ( $p['variations'] as $v ) {
					$vid = $var_map[ $v['id'] ] ?? nls_find( $pdo, $CONFIG, $CONFIG['sku_column'], $v['sku'] ?? '' );
					$vid = nls_write( $pdo, $CONFIG, $vid, nls_values( $CONFIG, $v, $p, $mode, $sync_stock ), $v['sku'] ?? '', $create && '' !== ( $v['sku'] ?? '' ) );
					if ( null === $vid ) {
						$warnings[] = 'variation ' . $v['id'] . ' skipped (no SKU or not found)';
					} else {
						$var_map[ $v['id'] ] = $vid;
					}
				}
				if ( null === $id ) {
					$id = reset( $var_map ) ?: null; // no parent row: link to the first variation row
				}
			} else {
				$id = nls_write( $pdo, $CONFIG, $id, nls_values( $CONFIG, $p, $p, $mode, $sync_stock ), $p['sku'] ?? '', $create );
			}
			$pdo->commit();

			if ( null === $id ) {
				nls_fail( 'product not found here and creating is not allowed' );
			}
			nls_out( array(
				'ok'         => true,
				'remote_id'  => (string) $id,
				'remote_url' => nls_url( $CONFIG, $id, $p['sku'] ?? '' ),
				'variations' => (object) $var_map,
				'warnings'   => $warnings,
			) );

		default:
			nls_fail( 'unknown action' );
	}
} catch ( Exception $e ) {
	if ( isset( $pdo ) && $pdo->inTransaction() ) {
		$pdo->rollBack();
	}
	nls_fail( 'database error: ' . $e->getMessage(), 500 );
}

/*
 * ---- nls-receiver-custom.php (optional) -------------------------------------
 * <?php
 * function nls_custom_upsert( PDO $pdo, array $config, array $data ) {
 *     $p = $data['product'];          // see PROTOCOL.md for all fields
 *     // ... your own queries / your framework's models ...
 *     return array( 'remote_id' => '123', 'remote_url' => 'https://...', 'variations' => array() );
 * }
 */
