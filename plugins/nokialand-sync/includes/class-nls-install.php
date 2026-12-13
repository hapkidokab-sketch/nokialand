<?php
defined( 'ABSPATH' ) || exit;

class NLS_Install {

	public static function activate() {
		self::create_tables();
		if ( ! get_option( 'nls_settings' ) ) {
			add_option( 'nls_settings', array(
				'auto_sync'      => 1,
				'feed_key'       => wp_generate_password( 32, false ),
				'log_days'       => 30,
			), '', 'no' );
		}
		if ( ! wp_next_scheduled( 'nls_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'nls_daily' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'nls_daily' );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'nls_db_version' ) !== NLS_DB_VERSION ) {
			self::create_tables();
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collate = $wpdb->get_charset_collate();

		dbDelta( "CREATE TABLE {$wpdb->prefix}nls_links (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			site_id varchar(40) NOT NULL,
			remote_id varchar(100) NOT NULL DEFAULT '',
			remote_url varchar(255) NOT NULL DEFAULT '',
			extra longtext NULL,
			last_hash varchar(64) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT '',
			message text NULL,
			synced_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY product_site (product_id,site_id),
			KEY site_id (site_id)
		) $collate;" );

		dbDelta( "CREATE TABLE {$wpdb->prefix}nls_log (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			level varchar(10) NOT NULL DEFAULT 'info',
			site_id varchar(40) NOT NULL DEFAULT '',
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			message text NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) $collate;" );

		update_option( 'nls_db_version', NLS_DB_VERSION );
	}
}
