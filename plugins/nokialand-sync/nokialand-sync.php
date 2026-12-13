<?php
/**
 * Plugin Name:       Nokialand Sync — همگام‌سازی محصولات با سایت‌های دیگر
 * Description:       ارسال محصولات ووکامرس به سایت‌های دیگر (ووکامرس یا سایت‌های کدنویسی‌شده) و به‌روزرسانی خودکار قیمت و موجودی آن‌ها هر بار که در این سایت تغییر کند.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * Author:            Tetis Agency
 * Text Domain:       nokialand-sync
 * License:           GPLv2 or later
 */

defined( 'ABSPATH' ) || exit;

define( 'NLS_VERSION', '1.0.0' );
define( 'NLS_DB_VERSION', '1' );
define( 'NLS_FILE', __FILE__ );
define( 'NLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'NLS_URL', plugin_dir_url( __FILE__ ) );

require_once NLS_DIR . 'includes/class-nls-exception.php';
require_once NLS_DIR . 'includes/class-nls-install.php';
require_once NLS_DIR . 'includes/class-nls-crypto.php';
require_once NLS_DIR . 'includes/class-nls-sites.php';
require_once NLS_DIR . 'includes/class-nls-links.php';
require_once NLS_DIR . 'includes/class-nls-log.php';
require_once NLS_DIR . 'includes/class-nls-payload.php';
require_once NLS_DIR . 'includes/connectors/class-nls-connector.php';
require_once NLS_DIR . 'includes/connectors/class-nls-connector-woocommerce.php';
require_once NLS_DIR . 'includes/connectors/class-nls-connector-generic.php';
require_once NLS_DIR . 'includes/class-nls-sync.php';
require_once NLS_DIR . 'includes/class-nls-rest.php';
require_once NLS_DIR . 'includes/class-nls-admin.php';

register_activation_hook( __FILE__, array( 'NLS_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NLS_Install', 'deactivate' ) );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', NLS_FILE, true );
	}
} );

add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>افزونه‌ی Nokialand Sync به ووکامرس نیاز دارد.</p></div>';
		} );
		return;
	}
	NLS_Install::maybe_upgrade();
	NLS_Sync::init();
	NLS_REST::init();
	if ( is_admin() ) {
		NLS_Admin::init();
	}
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		require_once NLS_DIR . 'includes/class-nls-cli.php';
		WP_CLI::add_command( 'nls', 'NLS_CLI' );
	}
} );
