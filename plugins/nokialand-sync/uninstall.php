<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}nls_links" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}nls_log" );
foreach ( (array) get_option( 'nls_sites', array() ) as $id => $s ) {
	delete_option( 'nls_catmap_' . $id );
}
delete_option( 'nls_sites' );
delete_option( 'nls_settings' );
delete_option( 'nls_db_version' );
wp_clear_scheduled_hook( 'nls_daily' );
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( '', array(), 'nokialand-sync' );
}
