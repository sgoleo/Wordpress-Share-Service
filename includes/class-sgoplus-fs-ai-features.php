<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Features — Free AI 功能實裝
 *
 * 職責：
 * - 提供手動觸發的 AI 功能（非自動）
 * - 文件描述生成
 * - 文件分類建議
 * - 搜尋語意擴展
 */
class AI_Features {

	private AI_Engine $engine;
	private AI_Cache $cache;

	public function __construct() {
		$this->engine = new AI_Engine();
		$this->cache = new AI_Cache();
	}

	/**
	 * 生成文件描述（手動觸發）
	 *
	 * 流程：
	 * 1. 檢查快取（30 天 TTL）
	 * 2. 若未命中，調用 AI Engine
	 * 3. 結果存入快取
	 * 4. 記錄 token 用量
	 *
	 * @param int $post_id 文章 ID
	 * @return string|WP_Error  生成的描述或錯誤
	 */
	public function generate_description( int $post_id ) {
		if ( ! $this->engine->is_available() ) {
			return new \WP_Error(
				'ai_not_available',
				__( 'AI 服務未設定。請先在設定中配置 AI Connector。', 'sgoplus-file-share' )
			);
		}

		// 1. 檢查快取
		$cached = $this->cache->get( $post_id, 'description' );
		if ( null !== $cached ) {
			return $cached;
		}

		// 2. 取得文件元數據
		$file_info = $this->get_file_info( $post_id );
		if ( is_wp_error( $file_info ) ) {
			return $file_info;
		}

		// 3. 構建提示詞
		$prompt = $this->build_description_prompt( $file_info );

		// 4. 調用 AI
		$result = $this->engine->call_text_generation( $prompt );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// 5. 清理結果
		$description = sanitize_textarea_field( $result );
		$description = wp_strip_all_tags( $description );

		// 限制長度（50-150 字）
		if ( strlen( $description ) < 50 ) {
			return new \WP_Error(
				'description_too_short',
				__( '生成的描述過短，請重試。', 'sgoplus-file-share' )
			);
		}

		// 6. 存入快取（30 天）
		$model = $this->get_used_model();
		$this->cache->set( $post_id, 'description', $description, $model );

		// 7. 記錄用量（可選：需要 token 計數）
		// $this->log_usage_for_description( ... );

		return $description;
	}

	/**
	 * 分類文件（建議分類標籤）
	 *
	 * 流程：
	 * 1. 檢查快取（7 天 TTL）
	 * 2. 調用 AI 進行分類
	 * 3. 解析 JSON 結果
	 * 4. 存入快取
	 *
	 * @param int $post_id 文章 ID
	 * @return array|WP_Error  ['tags' => [...], 'confidence' => 0.9] 或錯誤
	 */
	public function classify_file( int $post_id ) {
		if ( ! $this->engine->is_available() ) {
			return new \WP_Error(
				'ai_not_available',
				__( 'AI 服務未設定。', 'sgoplus-file-share' )
			);
		}

		// 1. 檢查快取
		$cached = $this->cache->get( $post_id, 'classification' );
		if ( null !== $cached ) {
			return json_decode( $cached, true );
		}

		// 2. 取得文件資訊
		$file_info = $this->get_file_info( $post_id );
		if ( is_wp_error( $file_info ) ) {
			return $file_info;
		}

		// 3. 構建提示詞
		$prompt = $this->build_classification_prompt( $file_info );

		// 4. 調用 AI
		$result = $this->engine->call_classification( $prompt );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// 5. 驗證結果結構
		if ( ! isset( $result['tags'] ) || ! is_array( $result['tags'] ) ) {
			return new \WP_Error(
				'invalid_classification_format',
				__( 'AI 分類結果格式無效。', 'sgoplus-file-share' )
			);
		}

		// 確保最多 5 個標籤
		$result['tags'] = array_slice( $result['tags'], 0, 5 );

		// 確保有信心分數
		if ( ! isset( $result['confidence'] ) ) {
			$result['confidence'] = 0.8;
		}

		// 6. 存入快取（7 天）
		$model = $this->get_used_model();
		$this->cache->set( $post_id, 'classification', wp_json_encode( $result ), $model );

		return $result;
	}

	/**
	 * 擴展搜尋查詢（語意擴展）
	 *
	 * 流程：
	 * 1. 檢查快取（1 小時 TTL）
	 * 2. 調用 AI 進行語意擴展
	 * 3. 解析 JSON 結果
	 * 4. 存入快取（注意：搜尋快取 TTL 較短）
	 *
	 * @param string $query 搜尋字串
	 * @return array|WP_Error  ['keywords' => [...]] 或錯誤
	 */
	public function enhance_search_query( string $query ) {
		if ( ! $this->engine->is_available() ) {
			return new \WP_Error(
				'ai_not_available',
				__( 'AI 服務未設定。', 'sgoplus-file-share' )
			);
		}

		// 清理輸入
		$query = sanitize_text_field( $query );
		if ( empty( $query ) ) {
			return new \WP_Error(
				'empty_query',
				__( '搜尋字串不能為空。', 'sgoplus-file-share' )
			);
		}

		// 1. 檢查快取（基於查詢字串，不基於 post_id）
		$cache_key = 'search_' . md5( $query );
		$cached = get_transient( 'sgoplus_ai_search_' . $cache_key );

		if ( false !== $cached ) {
			return json_decode( $cached, true );
		}

		// 2. 構建提示詞
		$prompt = $this->build_search_enhancement_prompt( $query );

		// 3. 調用 AI
		$result = $this->engine->call_classification( $prompt );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// 4. 驗證結果結構
		if ( ! isset( $result['keywords'] ) || ! is_array( $result['keywords'] ) ) {
			return new \WP_Error(
				'invalid_search_format',
				__( 'AI 搜尋擴展結果格式無效。', 'sgoplus-file-share' )
			);
		}

		// 確保最多 8 個關鍵詞
		$result['keywords'] = array_slice( $result['keywords'], 0, 8 );

		// 5. 存入快取（1 小時）
		set_transient( 'sgoplus_ai_search_' . $cache_key, wp_json_encode( $result ), 3600 );

		return $result;
	}

	/**
	 * 構建描述生成提示詞
	 *
	 * @param array $file_info
	 * @return string
	 */
	private function build_description_prompt( array $file_info ): string {
		return sprintf(
			__( '根據以下資訊生成 50-150 字的專業中文文件描述（勿重複檔名）：' . "\n" .
				'檔名：%s' . "\n" .
				'類型：%s' . "\n" .
				'大小：%s',
				'sgoplus-file-share'
			),
			$file_info['filename'],
			$file_info['type'],
			$file_info['size']
		);
	}

	/**
	 * 構建分類提示詞
	 *
	 * @param array $file_info
	 * @return string
	 */
	private function build_classification_prompt( array $file_info ): string {
		return sprintf(
			__( '根據檔名、類型建議最適合的 5 個分類標籤。' . "\n" .
				'可選：財務、法律、技術、營銷、人力資源、運營、其他' . "\n" .
				'檔名：%s' . "\n" .
				'請以 JSON 格式返回：' . "\n" .
				'{"tags": ["分類1", "分類2", ...], "confidence": 0.9}',
				'sgoplus-file-share'
			),
			$file_info['filename']
		);
	}

	/**
	 * 構建搜尋擴展提示詞
	 *
	 * @param string $query
	 * @return string
	 */
	private function build_search_enhancement_prompt( string $query ): string {
		return sprintf(
			__( '將以下搜尋意圖擴展為相關關鍵詞陣列（JSON 格式，最多 8 個）：' . "\n" .
				'「%s」' . "\n" .
				'格式：{"keywords": ["詞1", "詞2"]}',
				'sgoplus-file-share'
			),
			$query
		);
	}

	/**
	 * 取得文件元數據
	 *
	 * @param int $post_id
	 * @return array|WP_Error
	 */
	private function get_file_info( int $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post || 'sgoplus_file' !== $post->post_type ) {
			return new \WP_Error(
				'invalid_post',
				__( '無效的文件 ID。', 'sgoplus-file-share' )
			);
		}

		$filename = get_post_meta( $post_id, '_file_name', true );
		$file_size = get_post_meta( $post_id, '_file_size', true );

		if ( empty( $filename ) ) {
			return new \WP_Error(
				'no_filename',
				__( '文件名未找到。', 'sgoplus-file-share' )
			);
		}

		// 提取副檔名
		$file_extension = pathinfo( $filename, PATHINFO_EXTENSION );
		$file_type = ! empty( $file_extension ) ? strtoupper( $file_extension ) : 'UNKNOWN';

		// 格式化文件大小
		$size_formatted = $this->format_file_size( $file_size );

		return array(
			'filename' => sanitize_file_name( $filename ),
			'type' => $file_type,
			'size' => $size_formatted,
		);
	}

	/**
	 * 格式化文件大小（字節轉 KB/MB/GB）
	 *
	 * @param int $bytes
	 * @return string
	 */
	private function format_file_size( int $bytes ): string {
		if ( $bytes >= 1073741824 ) {
			return round( $bytes / 1073741824, 2 ) . ' GB';
		} elseif ( $bytes >= 1048576 ) {
			return round( $bytes / 1048576, 2 ) . ' MB';
		} elseif ( $bytes >= 1024 ) {
			return round( $bytes / 1024, 2 ) . ' KB';
		} else {
			return $bytes . ' B';
		}
	}

	/**
	 * 取得所使用的 AI 模型（用於記錄用量）
	 *
	 * @return string
	 */
	private function get_used_model(): string {
		// 簡化版：直接返回預設模型
		// 完整版應從實際的 API 回應中取得
		return get_option( 'sgoplus_ai_model_preference', 'claude-opus-4.6' );
	}
}
