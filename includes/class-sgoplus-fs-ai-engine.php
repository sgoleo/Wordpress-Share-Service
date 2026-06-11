<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Engine — WordPress 7.0 Connectors API 整合
 *
 * 職責：
 * - 檢查 AI Connector 可用性
 * - 封裝 wp_ai_client_prompt() 調用
 * - 統一錯誤處理和日誌記錄
 * - 模型偏好管理
 */
class AI_Engine {

	private bool $is_available = false;

	public function __construct() {
		$this->is_available = $this->check_connectors_available();
	}

	/**
	 * 檢查是否有可用的 AI Connector
	 *
	 * @return bool
	 */
	public function is_available(): bool {
		return $this->is_available;
	}

	/**
	 * 文本生成呼叫
	 *
	 * @param string $prompt        提示文本
	 * @param array  $model_pref    模型偏好順序 ['claude-opus-4.6', 'gpt-4o', 'gemini-3.1-pro']
	 * @return string|WP_Error      返回生成文本或 WP_Error
	 */
	public function call_text_generation( string $prompt, array $model_pref = array() ): string|\WP_Error {
		if ( ! $this->is_available ) {
			return new \WP_Error(
				'ai_not_available',
				__( 'AI Connector 未設定', 'sgoplus-file-share' )
			);
		}

		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return new \WP_Error(
				'ai_function_missing',
				__( 'WordPress 7.0 AI Client 不可用', 'sgoplus-file-share' )
			);
		}

		try {
			$builder = wp_ai_client_prompt()
				->with_text( $prompt );

			// 設定模型偏好
			if ( ! empty( $model_pref ) ) {
				$builder->using_model_preference( ...$model_pref );
			} else {
				// 使用設定中的預設模型
				$default_models = $this->get_model_preference();
				if ( ! empty( $default_models ) ) {
					$builder->using_model_preference( ...$default_models );
				}
			}

			// 執行呼叫
			$result = $builder->generate_text_result();

			if ( is_wp_error( $result ) ) {
				return $this->handle_error( $result );
			}

			// 提取生成的文本
			$text = '';
			foreach ( $result->toMessage()->getParts() as $part ) {
				if ( $part->isText() ) {
					$text .= $part->getText();
				}
			}

			// 記錄 token 用量
			$token_usage = $result->getTokenUsage();
			$provider_meta = $result->getProviderMetadata();
			$provider = isset( $provider_meta['id'] ) ? $provider_meta['id'] : '';
			if ( $token_usage && $provider ) {
				$this->log_usage( $provider, $token_usage->input, $token_usage->output );
			}

			return $text;

		} catch ( \Exception $e ) {
			$error = new \WP_Error(
				'ai_exception',
				sprintf(
					__( 'AI 呼叫失敗: %s', 'sgoplus-file-share' ),
					$e->getMessage()
				)
			);

			return $this->handle_error( $error );
		}
	}

	/**
	 * 分類呼叫（返回 JSON 物件）
	 *
	 * @param string $prompt
	 * @return array|WP_Error
	 */
	public function call_classification( string $prompt ): array|\WP_Error {
		$result = $this->call_text_generation( $prompt );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		// 嘗試解析為 JSON
		$decoded = json_decode( $result, true );

		if ( json_last_error() !== JSON_ERROR_NONE ) {
			return new \WP_Error(
				'ai_json_decode_error',
				sprintf(
					__( '無法解析 AI 回應: %s', 'sgoplus-file-share' ),
					json_last_error_msg()
				)
			);
		}

		return $decoded;
	}

	/**
	 * 檢查 AI 是否支援特定功能（無需 API 呼叫）
	 *
	 * @param string $capability  'text_generation'|'classification'|'search_enhancement'
	 * @return bool
	 */
	public function check_support_for( string $capability ): bool {
		if ( ! $this->is_available ) {
			return false;
		}

		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return false;
		}

		// 實際上 WordPress 7.0 AI Client 支援所有文本生成能力
		$supported = array(
			'text_generation',
			'classification',
			'search_enhancement',
		);

		return in_array( $capability, $supported, true );
	}

	/**
	 * 記錄 AI 使用量
	 *
	 * @param string $provider       'anthropic'|'openai'|'google'
	 * @param int    $input_tokens   輸入 token 數
	 * @param int    $output_tokens  輸出 token 數
	 * @return void
	 */
	public function log_usage( string $provider, int $input_tokens, int $output_tokens ): void {
		global $wpdb;

		$month = gmdate( 'Y-m' );

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$wpdb->prefix}sgoplus_ai_usage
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
	}

	/**
	 * 取得設定中的模型偏好
	 *
	 * @return array
	 */
	private function get_model_preference(): array {
		$models = get_option( 'sgoplus_ai_model_preference' );

		if ( empty( $models ) ) {
			// 預設值
			return array(
				'claude-opus-4.6',
				'gpt-4o',
				'gemini-3.1-pro',
			);
		}

		return (array) $models;
	}

	/**
	 * 檢查 Connectors 是否有可用的 AI Provider
	 *
	 * @return bool
	 */
	private function check_connectors_available(): bool {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return false;
		}

		try {
			// Check if text generation is supported by configured/active connectors
			$builder = wp_ai_client_prompt( 'test' );
			return $builder->is_supported_for_text_generation();
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * 統一錯誤處理（記錄到 debug.log）
	 *
	 * @param WP_Error $error
	 * @return WP_Error
	 */
	private function handle_error( \WP_Error $error ): \WP_Error {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log(
				sprintf(
					'[SGOplus AI] %s: %s',
					$error->get_error_code(),
					$error->get_error_message()
				)
			);
		}

		return $error;
	}
}
