<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Cache — AI 結果快取和用量追蹤管理
 *
 * 職責：
 * - 管理 AI 結果快取（讀寫、過期）
 * - 追蹤月度 AI 用量
 * - 提供快取狀態查詢（命中率等）
 */
class AI_Cache {

	// 快取 TTL（秒）
	const CACHE_TTL_DESCRIPTION    = 2592000;  // 30 * DAY_IN_SECONDS
	const CACHE_TTL_CLASSIFICATION = 604800;   // 7 * DAY_IN_SECONDS
	const CACHE_TTL_SEARCH         = 3600;     // HOUR_IN_SECONDS

	/**
	 * 取得快取結果
	 *
	 * @param int    $post_id   文章 ID
	 * @param string $ai_type   AI 類型 ('description'|'classification'|'search'|'analysis')
	 * @return string|null      快取結果或 null
	 */
	public function get( int $post_id, string $ai_type ): ?string {
		global $wpdb;

		$table = $wpdb->prefix . 'sgoplus_ai_cache';

		$result = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ai_output FROM {$table}
				WHERE post_id = %d
				AND ai_type = %s
				AND expires_at > NOW()
				LIMIT 1",
				$post_id,
				$ai_type
			)
		);

		return $result;
	}

	/**
	 * 設定快取結果
	 *
	 * @param int    $post_id    文章 ID
	 * @param string $ai_type    AI 類型
	 * @param string $output     AI 生成輸出
	 * @param string $model      使用的模型 (可選)
	 * @return bool
	 */
	public function set( int $post_id, string $ai_type, string $output, string $model = null ): bool {
		global $wpdb;

		$table = $wpdb->prefix . 'sgoplus_ai_cache';
		$ttl   = $this->get_ttl_for_type( $ai_type );

		// 刪除舊的快取（同類型）
		$wpdb->delete(
			$table,
			array(
				'post_id' => $post_id,
				'ai_type' => $ai_type,
			)
		);

		// 插入新快取
		$result = $wpdb->insert(
			$table,
			array(
				'post_id'    => $post_id,
				'ai_type'    => $ai_type,
				'ai_output'  => $output,
				'ai_model'   => $model,
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'expires_at' => gmdate( 'Y-m-d H:i:s', time() + $ttl ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		return $result !== false;
	}

	/**
	 * 記錄用戶對 AI 結果的評分
	 *
	 * @param int    $post_id   文章 ID
	 * @param string $ai_type   AI 類型
	 * @param int    $rating    評分 (1=接受, 0=拒絕)
	 * @return bool
	 */
	public function rate( int $post_id, string $ai_type, int $rating ): bool {
		global $wpdb;

		$table = $wpdb->prefix . 'sgoplus_ai_cache';

		if ( ! in_array( $rating, array( 0, 1 ), true ) ) {
			return false;
		}

		$result = $wpdb->update(
			$table,
			array( 'rating' => $rating ),
			array(
				'post_id' => $post_id,
				'ai_type' => $ai_type,
			),
			array( '%d' ),
			array( '%d', '%s' )
		);

		return $result !== false;
	}

	/**
	 * 取得快取命中率（百分比）
	 *
	 * @return float  0-100 之間的百分比
	 */
	public function get_cache_hit_rate(): float {
		global $wpdb;

		$table = $wpdb->prefix . 'sgoplus_ai_cache';

		// 計算有效快取數（未過期）
		$valid_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table}
			WHERE expires_at > NOW()"
		);

		// 計算總快取數
		$total_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table}"
		);

		if ( $total_count === 0 ) {
			return 0.0;
		}

		return ( $valid_count / $total_count ) * 100;
	}

	/**
	 * 記錄 AI 用量
	 *
	 * @param string $provider       AI 提供商 ('anthropic'|'openai'|'google')
	 * @param int    $input_tokens   輸入 token 數
	 * @param int    $output_tokens  輸出 token 數
	 * @return bool
	 */
	public function log_usage( string $provider, int $input_tokens, int $output_tokens ): bool {
		global $wpdb;

		$table = $wpdb->prefix . 'sgoplus_ai_usage';
		$month = gmdate( 'Y-m' );

		$result = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table}
				(month, ai_provider, request_count, input_tokens, output_tokens)
				VALUES (%s, %s, 1, %d, %d)
				ON DUPLICATE KEY UPDATE
				request_count = request_count + 1,
				input_tokens = input_tokens + %d,
				output_tokens = output_tokens + %d,
				updated_at = NOW()",
				$month,
				$provider,
				$input_tokens,
				$output_tokens,
				$input_tokens,
				$output_tokens
			)
		);

		return $result !== false;
	}

	/**
	 * 取得月度用量統計
	 *
	 * @param string $month  月份 ('YYYY-MM' 格式，預設當前月)
	 * @return array
	 */
	public function get_monthly_usage( string $month = null ): array {
		global $wpdb;

		if ( null === $month ) {
			$month = gmdate( 'Y-m' );
		}

		$table = $wpdb->prefix . 'sgoplus_ai_usage';

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ai_provider, request_count, input_tokens, output_tokens
				FROM {$table}
				WHERE month = %s",
				$month
			),
			ARRAY_A
		);

		return $results ?: array();
	}

	/**
	 * 清理過期快取
	 *
	 * @return int  刪除的行數
	 */
	public function cleanup_expired(): int {
		global $wpdb;

		$table = $wpdb->prefix . 'sgoplus_ai_cache';

		$result = $wpdb->query(
			"DELETE FROM {$table}
			WHERE expires_at <= NOW()"
		);

		return (int) $result;
	}

	/**
	 * 取得特定類型的 TTL
	 *
	 * @param string $ai_type  AI 類型
	 * @return int             TTL（秒）
	 */
	private function get_ttl_for_type( string $ai_type ): int {
		switch ( $ai_type ) {
			case 'description':
				return self::CACHE_TTL_DESCRIPTION;
			case 'classification':
				return self::CACHE_TTL_CLASSIFICATION;
			case 'search':
				return self::CACHE_TTL_SEARCH;
			case 'analysis':
				return self::CACHE_TTL_DESCRIPTION; // 進階分析同描述 TTL
			default:
				return self::CACHE_TTL_DESCRIPTION;
		}
	}
}
