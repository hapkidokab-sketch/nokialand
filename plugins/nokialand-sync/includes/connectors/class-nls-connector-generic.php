<?php
defined( 'ABSPATH' ) || exit;

/**
 * Target site is custom code (PHP, Laravel, Node, ...): we POST signed JSON to one endpoint
 * on that site. receiver/nls-receiver.php is a ready-made endpoint for PHP + MySQL sites;
 * any developer can implement the same small contract in another language (see receiver/PROTOCOL.md).
 *
 * Request:  POST {endpoint}  body {"action": "...", "source": "<home url>", "data": {...}}
 *           headers X-NLS-Timestamp, X-NLS-Signature = hex(hmac_sha256(timestamp + "." + body, secret)),
 *           Authorization: Bearer <token> (if a token is set)
 * Response: {"ok": true, ...} or {"ok": false, "error": "..."}
 */
class NLS_Connector_Generic extends NLS_Connector {

	private function call( $action, array $data = array() ) {
		$endpoint = $this->site['endpoint'] ?: $this->site['url'];
		if ( '' === $endpoint ) {
			throw new NLS_Exception( 'آدرس دریافت‌کننده (endpoint) برای این سایت ثبت نشده.' );
		}
		if ( '' === $this->site['secret'] ) {
			throw new NLS_Exception( 'کلید امضا (secret) برای این سایت ثبت نشده.' );
		}
		$body    = wp_json_encode( array(
			'action' => $action,
			'source' => home_url(),
			'data'   => $data,
		), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$ts      = (string) time();
		$headers = array(
			'X-NLS-Timestamp' => $ts,
			'X-NLS-Signature' => hash_hmac( 'sha256', $ts . '.' . $body, $this->site['secret'] ),
		);
		if ( '' !== $this->site['token'] ) {
			$headers['Authorization'] = 'Bearer ' . $this->site['token'];
		}
		$r = $this->request( 'POST', $endpoint, $body, $headers );
		if ( ! is_array( $r['body'] ) || empty( $r['body']['ok'] ) ) {
			$err = is_array( $r['body'] ) && isset( $r['body']['error'] ) ? $r['body']['error'] : 'پاسخ نامعتبر از سایت مقصد';
			throw new NLS_Exception( (string) $err, $r['code'], $r['body'] );
		}
		return $r['body'];
	}

	public function test() {
		$r = $this->call( 'ping' );
		return 'اتصال برقرار است. ' . ( isset( $r['message'] ) ? sanitize_text_field( $r['message'] ) : '' );
	}

	public function find_by_sku( $sku ) {
		if ( '' === (string) $sku ) {
			return null;
		}
		$r = $this->call( 'find', array( 'sku' => (string) $sku ) );
		if ( empty( $r['remote_id'] ) ) {
			return null;
		}
		return array(
			'remote_id'  => (string) $r['remote_id'],
			'remote_url' => (string) ( $r['remote_url'] ?? '' ),
		);
	}

	public function create( array $p ) {
		$r = $this->call( 'upsert', array(
			'mode'      => 'full',
			'remote_id' => null,
			'create'    => true,
			'status'    => $this->site['create_status'],
			'options'   => $this->options(),
			'product'   => $p,
		) );
		if ( empty( $r['remote_id'] ) ) {
			throw new NLS_Exception( 'سایت مقصد شناسه‌ی محصول (remote_id) را برنگرداند.' );
		}
		return array(
			'remote_id'  => (string) $r['remote_id'],
			'remote_url' => (string) ( $r['remote_url'] ?? '' ),
			'extra'      => array( 'variations' => (array) ( $r['variations'] ?? array() ) ),
			'warnings'   => array_map( 'strval', (array) ( $r['warnings'] ?? array() ) ),
		);
	}

	public function update( $remote_id, array $p, $mode, array $extra ) {
		$r = $this->call( 'upsert', array(
			'mode'       => $mode,
			'remote_id'  => (string) $remote_id,
			'create'     => false,
			'options'    => $this->options(),
			'variations' => (array) ( $extra['variations'] ?? array() ),
			'product'    => $p,
		) );
		if ( isset( $r['variations'] ) ) {
			$extra['variations'] = (array) $r['variations'];
		}
		return array(
			'remote_url' => (string) ( $r['remote_url'] ?? '' ),
			'extra'      => $extra,
			'warnings'   => array_map( 'strval', (array) ( $r['warnings'] ?? array() ) ),
		);
	}

	private function options() {
		return array(
			'sync_stock'  => (bool) $this->site['sync_stock'],
			'send_images' => (bool) $this->site['send_images'],
		);
	}
}
