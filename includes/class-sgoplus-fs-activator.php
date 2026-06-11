<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Activator {

	public static function activate() {
		// Register CPT and flush rewrite rules
		\SGOplus\File_Share\CPT::register_post_type_static();
		flush_rewrite_rules();

		// Create AI cache and usage tables
		self::create_tables();

		// Schedule AI cache cleanup task
		self::schedule_cleanup_task();
	}

	private static function schedule_cleanup_task() {
		if ( ! wp_next_scheduled( 'sgoplus_ai_cleanup_expired_cache' ) ) {
			wp_schedule_event( time(), 'daily', 'sgoplus_ai_cleanup_expired_cache' );
		}
	}

	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		// 1. AI Cache Table
		$ai_cache_table = $wpdb->prefix . 'sgoplus_ai_cache';
		$ai_cache_sql   = "CREATE TABLE {$ai_cache_table} (
			id         BIGINT AUTO_INCREMENT PRIMARY KEY,
			post_id    BIGINT      NOT NULL,
			ai_type    VARCHAR(50) NOT NULL,
			ai_output  LONGTEXT    NOT NULL,
			ai_model   VARCHAR(100),
			rating     TINYINT(1),
			created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
			expires_at DATETIME    NOT NULL,
			INDEX idx_post_id (post_id),
			INDEX idx_ai_type (ai_type),
			INDEX idx_expires_at (expires_at)
		) {$charset_collate};";

		// 2. AI Usage Table
		$ai_usage_table = $wpdb->prefix . 'sgoplus_ai_usage';
		$ai_usage_sql   = "CREATE TABLE {$ai_usage_table} (
			month          CHAR(7)     NOT NULL,
			ai_provider    VARCHAR(50) NOT NULL,
			request_count  INT         DEFAULT 0,
			input_tokens   INT         DEFAULT 0,
			output_tokens  INT         DEFAULT 0,
			created_at     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (month, ai_provider),
			INDEX idx_month (month)
		) {$charset_collate};";

		dbDelta( $ai_cache_sql );
		dbDelta( $ai_usage_sql );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'sgoplus_ai_cleanup_expired_cache' );
	}
}
