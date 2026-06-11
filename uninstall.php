<?php
/**
 * SGOplus File Share Free Uninstall
 *
 * Fired when the plugin is deleted from the WordPress admin dashboard.
 * Cleans up all database tables, options, and scheduled cron events.
 *
 * @package SGOplus_File_Share_Free
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// 1. Drop Custom Database Tables
$tables = array(
	$wpdb->prefix . 'sgoplus_ai_cache',
	$wpdb->prefix . 'sgoplus_ai_usage',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( "DROP TABLE IF EXISTS " . esc_sql( $table ) );
}

// 2. Delete Options
$options = array(
	'sgoplus_fs_db_version',
	'sgoplus_fs_acceleration_mode',
	'sgoplus_ai_model_preference',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// 3. Clear Scheduled Cron Tasks
wp_clear_scheduled_hook( 'sgoplus_ai_cleanup_expired_cache' );
