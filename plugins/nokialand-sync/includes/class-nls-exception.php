<?php
defined( 'ABSPATH' ) || exit;

/**
 * Error raised by connectors. Carries the HTTP status and the decoded response body.
 */
class NLS_Exception extends Exception {
	/** @var mixed */
	public $data;

	public function __construct( $message, $code = 0, $data = null ) {
		parent::__construct( $message, (int) $code );
		$this->data = $data;
	}
}
