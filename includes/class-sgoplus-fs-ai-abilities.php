<?php

namespace SGOplus\File_Share;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI Abilities — WordPress 7.0 Abilities API 整合
 *
 * 職責：
 * - 向 WordPress 7.0 Abilities API 註冊 AI 功能
 * - 定義權限檢查規則
 * - 在 Media 和 Edit Post 中展示 AI 功能
 */
class AI_Abilities {

	private AI_Engine $engine;

	public function __construct() {
		$this->engine = new AI_Engine();
		add_action( 'wp_loaded', array( $this, 'register_abilities' ) );
	}

	/**
	 * 向 WordPress 7.0 Abilities API 註冊三個 AI 功能
	 *
	 * 註冊時機：wp_loaded hook
	 * - 確保 WordPress 初始化完成
	 * - 確保用戶已認證
	 * - 確保所有 hooks 都可用
	 *
	 * @return void
	 */
	public function register_abilities(): void {
		// 檢查 Abilities API 是否可用
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		// 1. Generate Description Ability
		wp_register_ability(
			'sgoplus/generate-description',
			array(
				'label' => __( 'Generate File Description', 'sgoplus-file-share' ),
				'description' => __( 'Automatically generate AI-powered file descriptions using WordPress 7.0 AI Connectors.', 'sgoplus-file-share' ),
				'capability' => 'edit_posts',
				'context' => array( 'post', 'media' ),
				'supported_contexts' => array(
					'sgoplus_fs_file',
				),
			)
		);

		// 2. Classify File Ability
		wp_register_ability(
			'sgoplus/classify-file',
			array(
				'label' => __( 'Classify File', 'sgoplus-file-share' ),
				'description' => __( 'Suggest classification tags for files using AI analysis.', 'sgoplus-file-share' ),
				'capability' => 'edit_posts',
				'context' => array( 'post', 'media' ),
				'supported_contexts' => array(
					'sgoplus_fs_file',
				),
			)
		);

		// 3. Enhance Search Ability
		wp_register_ability(
			'sgoplus/enhance-search',
			array(
				'label' => __( 'Enhance Search', 'sgoplus-file-share' ),
				'description' => __( 'Expand search queries with semantically related keywords.', 'sgoplus-file-share' ),
				'capability' => 'read',
				'context' => array( 'post', 'rest' ),
				'supported_contexts' => array(
					'search',
				),
			)
		);
	}

	/**
	 * 檢查用戶是否可以生成描述
	 *
	 * 權限檢查：
	 * 1. 用戶必須能夠編輯該文章
	 * 2. AI 服務必須可用
	 * 3. 文章必須是 sgoplus_fs_file 類型
	 *
	 * @param int $post_id 文章 ID
	 * @return bool
	 */
	public function can_generate_description( int $post_id ): bool {
		// 檢查用戶是否可編輯文章
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		// 檢查文章類型
		$post = get_post( $post_id );
		if ( ! $post || 'sgoplus_fs_file' !== $post->post_type ) {
			return false;
		}

		// 檢查 AI 服務是否可用
		return $this->engine->is_available();
	}

	/**
	 * 檢查用戶是否可以分類文件
	 *
	 * 權限檢查：
	 * 1. 用戶必須能夠編輯該文章
	 * 2. AI 服務必須可用
	 * 3. 文章必須是 sgoplus_fs_file 類型
	 *
	 * @param int $post_id 文章 ID
	 * @return bool
	 */
	public function can_classify_file( int $post_id ): bool {
		// 檢查用戶是否可編輯文章
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		// 檢查文章類型
		$post = get_post( $post_id );
		if ( ! $post || 'sgoplus_fs_file' !== $post->post_type ) {
			return false;
		}

		// 檢查 AI 服務是否可用
		return $this->engine->is_available();
	}

	/**
	 * 檢查用戶是否可以使用搜尋增強
	 *
	 * 權限檢查：
	 * 1. 用戶必須可讀（任何登入用戶或公開）
	 * 2. AI 服務必須可用
	 *
	 * 注意：搜尋增強對所有人開放（無特殊權限）
	 *
	 * @return bool
	 */
	public function can_enhance_search(): bool {
		// 檢查 AI 服務是否可用
		// 搜尋增強對所有人開放，無需特殊權限
		return $this->engine->is_available();
	}

	/**
	 * 獲取能力可用性狀態
	 *
	 * 用於在前端顯示哪些功能可用
	 *
	 * @param int    $post_id   文章 ID（可選）
	 * @param string $context   'post' 或 'search'
	 * @return array ['generate_description' => bool, 'classify_file' => bool, 'enhance_search' => bool]
	 */
	public function get_available_abilities( int $post_id = 0, string $context = 'post' ): array {
		$abilities = array(
			'generate_description' => false,
			'classify_file' => false,
			'enhance_search' => true, // 搜尋增強總是顯示（如果 AI 可用）
		);

		// 如果有 post_id，檢查編輯權限
		if ( $post_id > 0 ) {
			$abilities['generate_description'] = $this->can_generate_description( $post_id );
			$abilities['classify_file'] = $this->can_classify_file( $post_id );
		}

		// 檢查 AI 服務可用性
		if ( ! $this->engine->is_available() ) {
			$abilities['generate_description'] = false;
			$abilities['classify_file'] = false;
			$abilities['enhance_search'] = false;
		}

		return $abilities;
	}

	/**
	 * 取得 AI 功能的狀態訊息（用於 UI 提示）
	 *
	 * @return string 狀態訊息（可空）
	 */
	public function get_status_message(): string {
		if ( ! $this->engine->is_available() ) {
			return __( 'AI Connector 未設定。請在設定中配置 WordPress 7.0 Connector。', 'sgoplus-file-share' );
		}

		return __( 'AI 功能已就緒', 'sgoplus-file-share' );
	}
}
