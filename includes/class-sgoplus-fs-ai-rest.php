<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI REST — REST API 端點實裝
 *
 * 職責：
 * - 向 WordPress REST API 註冊三個 POST 端點
 * - 處理請求驗證和權限檢查
 * - 調用 AI_Features 方法並返回結果
 * - 統一的錯誤和成功回應格式
 */
class AI_REST {

	private AI_Features $features;
	private AI_Abilities $abilities;
	private const API_NAMESPACE = 'sgoplus-ai/v1';

	public function __construct() {
		$this->features = new AI_Features();
		$this->abilities = new AI_Abilities();
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * 向 WordPress REST API 註冊三個路由
	 *
	 * 時機：rest_api_init hook
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// 1. Generate Description 端點
		register_rest_route(
			self::API_NAMESPACE,
			'/generate-description',
			array(
				'methods' => 'POST',
				'callback' => array( $this, 'generate_description_handler' ),
				'permission_callback' => array( $this, 'check_edit_post_permission' ),
				'args' => array(
					'post_id' => array(
						'type' => 'integer',
						'required' => true,
						'description' => __( 'The ID of the file post', 'sgoplus-file-share' ),
					),
				),
			)
		);

		// 2. Classify File 端點
		register_rest_route(
			self::API_NAMESPACE,
			'/classify-file',
			array(
				'methods' => 'POST',
				'callback' => array( $this, 'classify_file_handler' ),
				'permission_callback' => array( $this, 'check_edit_post_permission' ),
				'args' => array(
					'post_id' => array(
						'type' => 'integer',
						'required' => true,
						'description' => __( 'The ID of the file post', 'sgoplus-file-share' ),
					),
				),
			)
		);

		// 3. Enhance Search 端點
		register_rest_route(
			self::API_NAMESPACE,
			'/enhance-search',
			array(
				'methods' => 'POST',
				'callback' => array( $this, 'enhance_search_handler' ),
				'permission_callback' => array( $this, 'check_read_permission' ),
				'args' => array(
					'query' => array(
						'type' => 'string',
						'required' => true,
						'description' => __( 'The search query to enhance', 'sgoplus-file-share' ),
					),
				),
			)
		);
	}

	/**
	 * 生成描述端點處理器
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function generate_description_handler( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'post_id' );

		// 驗證 post_id
		if ( $post_id <= 0 ) {
			return $this->error_response(
				'invalid_post_id',
				__( 'Invalid post ID', 'sgoplus-file-share' ),
				400
			);
		}

		// 再次檢查權限
		if ( ! $this->abilities->can_generate_description( $post_id ) ) {
			return $this->error_response(
				'insufficient_permissions',
				__( 'You do not have permission to generate descriptions for this file', 'sgoplus-file-share' ),
				403
			);
		}

		// 調用 AI_Features
		$result = $this->features->generate_description( $post_id );

		// 檢查錯誤
		if ( is_wp_error( $result ) ) {
			return $this->error_response(
				$result->get_error_code(),
				$result->get_error_message(),
				400
			);
		}

		// 確保結果是字串
		if ( ! is_string( $result ) ) {
			return $this->error_response(
				'invalid_description_format',
				__( 'AI 描述結果格式無效。', 'sgoplus-file-share' ),
				500
			);
		}

		// 成功回應
		return $this->success_response(
			array(
				'description' => $result,
				'model' => 'claude-opus-4.6',
				'post_id' => $post_id,
			)
		);
	}

	/**
	 * 分類文件端點處理器
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function classify_file_handler( \WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'post_id' );

		// 驗證 post_id
		if ( $post_id <= 0 ) {
			return $this->error_response(
				'invalid_post_id',
				__( 'Invalid post ID', 'sgoplus-file-share' ),
				400
			);
		}

		// 再次檢查權限
		if ( ! $this->abilities->can_classify_file( $post_id ) ) {
			return $this->error_response(
				'insufficient_permissions',
				__( 'You do not have permission to classify this file', 'sgoplus-file-share' ),
				403
			);
		}

		// 調用 AI_Features
		$result = $this->features->classify_file( $post_id );

		// 檢查錯誤
		if ( is_wp_error( $result ) ) {
			return $this->error_response(
				$result->get_error_code(),
				$result->get_error_message(),
				400
			);
		}

		// 確保結果是陣列且包含 tags 鍵
		if ( ! is_array( $result ) || ! isset( $result['tags'] ) || ! is_array( $result['tags'] ) ) {
			return $this->error_response(
				'invalid_classification_format',
				__( 'AI 分類結果格式無效。', 'sgoplus-file-share' ),
				500
			);
		}

		// 成功回應
		return $this->success_response(
			array(
				'tags' => $result['tags'],
				'confidence' => $result['confidence'] ?? 0.8,
				'model' => 'claude-opus-4.6',
				'post_id' => $post_id,
			)
		);
	}

	/**
	 * 搜尋增強端點處理器
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function enhance_search_handler( \WP_REST_Request $request ) {
		$query = sanitize_text_field( $request->get_param( 'query' ) );

		// 驗證查詢
		if ( empty( $query ) ) {
			return $this->error_response(
				'empty_query',
				__( 'Search query cannot be empty', 'sgoplus-file-share' ),
				400
			);
		}

		// 再次檢查權限
		if ( ! $this->abilities->can_enhance_search() ) {
			return $this->error_response(
				'ai_not_available',
				__( 'AI service is not available', 'sgoplus-file-share' ),
				403
			);
		}

		// 調用 AI_Features
		$result = $this->features->enhance_search_query( $query );

		// 檢查錯誤
		if ( is_wp_error( $result ) ) {
			return $this->error_response(
				$result->get_error_code(),
				$result->get_error_message(),
				400
			);
		}

		// 確保結果是陣列且包含 keywords 鍵
		if ( ! is_array( $result ) || ! isset( $result['keywords'] ) || ! is_array( $result['keywords'] ) ) {
			return $this->error_response(
				'invalid_search_format',
				__( 'AI 搜尋擴展結果格式無效。', 'sgoplus-file-share' ),
				500
			);
		}

		// 成功回應
		return $this->success_response(
			array(
				'original_query' => $query,
				'keywords' => $result['keywords'],
				'model' => 'claude-opus-4.6',
			)
		);
	}

	/**
	 * 編輯文章權限檢查
	 *
	 * 用於：generate-description, classify-file
	 *
	 * @param \WP_REST_Request $request
	 * @return bool
	 */
	private function check_edit_post_permission( \WP_REST_Request $request ): bool {
		// 用戶必須已登入
		if ( ! is_user_logged_in() ) {
			return false;
		}

		// 取得 post_id
		$post_id = (int) $request->get_param( 'post_id' );

		// 檢查用戶是否可編輯該文章
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * 讀取權限檢查
	 *
	 * 用於：enhance-search
	 *
	 * @param \WP_REST_Request $request
	 * @return bool
	 */
	private function check_read_permission( \WP_REST_Request $request ): bool {
		// 搜尋增強對所有人開放（無特殊權限需要）
		// 但我們仍可以在需要時限制為已認證用戶
		return true;
	}

	/**
	 * 成功回應格式
	 *
	 * @param array $data
	 * @return \WP_REST_Response
	 */
	private function success_response( array $data ): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'success' => true,
				'data' => $data,
			)
		);
	}

	/**
	 * 錯誤回應格式
	 *
	 * @param string $code 錯誤碼
	 * @param string $message 錯誤訊息
	 * @param int    $status HTTP 狀態碼
	 * @return \WP_REST_Response
	 */
	private function error_response( string $code, string $message, int $status = 400 ): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'success' => false,
				'error' => array(
					'code' => $code,
					'message' => $message,
				),
			),
			$status
		);
	}
}
