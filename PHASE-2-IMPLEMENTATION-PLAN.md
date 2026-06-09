# Phase 2 實作計畫：AI 基礎建設

**Phase 1 完成**: 2026-06-09  
**Phase 2 開始**: 2026-06-12  
**Phase 2 里程碑**: 2026-07-07（14 天開發）  
**工作範圍**: 14 天（基於 PHASE-1-RESEARCH.md 確認的 WP 7.0 API）

---

## 實作順序（FREE 版優先，同步至 PRO）

### 第 1 天：資料庫 + AI Engine 基礎架構

#### 1.1 建立資料庫表（wp-cli 或 activation hook）
```sql
-- 表 1: AI 結果快取（30 天自動過期）
CREATE TABLE wp_sgoplus_ai_cache (
    id         BIGINT AUTO_INCREMENT PRIMARY KEY,
    post_id    BIGINT      NOT NULL,
    ai_type    VARCHAR(50) NOT NULL,      -- 'description'|'classification'|'search'|'analysis'
    ai_output  LONGTEXT    NOT NULL,
    ai_model   VARCHAR(100),              -- 'claude-opus-4.6'|'gpt-4o' 等
    rating     TINYINT(1),                -- 1=接受, 0=拒絕, NULL=未反饋
    created_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME    NOT NULL,
    INDEX idx_post_id (post_id),
    INDEX idx_ai_type (ai_type),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 表 2: 月度用量追蹤
CREATE TABLE wp_sgoplus_ai_usage (
    month          CHAR(7)     NOT NULL,  -- 'YYYY-MM' 格式
    ai_provider    VARCHAR(50) NOT NULL,  -- 'anthropic'|'openai'|'google'
    request_count  INT         DEFAULT 0,
    input_tokens   INT         DEFAULT 0,
    output_tokens  INT         DEFAULT 0,
    created_at     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (month, ai_provider),
    INDEX idx_month (month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 1.2 實作 `class-sgoplus-fs-ai-engine.php`（2 天）
**職責**：
- 檢查 Connectors API 可用性
- 封裝 `wp_ai_client_prompt()` 調用
- 統一錯誤處理
- 模型偏好管理

**關鍵方法**：
```php
class SGOplus_FS_AI_Engine {
    public function __construct()
    public function is_available(): bool                    // 檢查是否有可用 Connector
    public function call_text_generation( 
        string $prompt, 
        array $model_preference = [] 
    ): string|WP_Error
    public function call_classification( 
        string $prompt 
    ): array|WP_Error
    public function check_support_for( 
        string $capability 
    ): bool                                                 // 不消耗配額
    public function log_usage( 
        string $provider, 
        int $input_tokens, 
        int $output_tokens 
    ): void
    private function get_model_preference(): array         // 取得設定的模型偏好
    private function handle_error( 
        WP_Error $error 
    ): WP_Error                                            // 記錄至 debug.log
}
```

**初始化流程**：
```php
add_action( 'init', function() {
    // 只在需要時實例化
    add_filter( 'sgoplus_fs_get_ai_engine', function() {
        return new SGOplus_FS_AI_Engine();
    } );
} );

// 使用方式
$engine = apply_filters( 'sgoplus_fs_get_ai_engine', null );
if ( $engine && $engine->is_available() ) {
    $result = $engine->call_text_generation( $prompt );
}
```

---

### 第 3 天：AI 快取層

#### 3.1 實作 `class-sgoplus-fs-ai-cache.php`（1 天）
**職責**：
- 管理快取的寫入、讀取、過期
- 追蹤月度用量
- 提供快取狀態查詢

**關鍵方法**：
```php
class SGOplus_FS_AI_Cache {
    // TTL 常數
    const CACHE_TTL_DESCRIPTION   = 30 * DAY_IN_SECONDS;  // 30 天
    const CACHE_TTL_CLASSIFICATION = 7 * DAY_IN_SECONDS;  // 7 天
    const CACHE_TTL_SEARCH         = HOUR_IN_SECONDS;      // 1 小時
    
    public function get( 
        int $post_id, 
        string $ai_type 
    ): ?string                                             // 返回快取結果或 null
    
    public function set( 
        int $post_id, 
        string $ai_type, 
        string $output, 
        string $model = null 
    ): bool
    
    public function rate( 
        int $post_id, 
        string $ai_type, 
        int $rating 
    ): bool                                                // 1=接受, 0=拒絕
    
    public function get_cache_hit_rate(): float           // 快取命中率百分比
    
    public function log_usage( 
        string $provider, 
        int $input_tokens, 
        int $output_tokens 
    ): void
    
    public function get_monthly_usage( 
        string $month = null 
    ): array                                               // 返回當月用量統計
    
    public function cleanup_expired(): int                // 清理過期快取，返回刪除行數
}
```

**自動清理**：
```php
// 每日定時任務
add_action( 'wp_scheduled_event_sgoplus_ai_cleanup', function() {
    $cache = new SGOplus_FS_AI_Cache();
    $cache->cleanup_expired();
} );

// 在 activation hook 中註冊
if ( ! wp_next_scheduled( 'wp_scheduled_event_sgoplus_ai_cleanup' ) ) {
    wp_schedule_event( time(), 'daily', 'wp_scheduled_event_sgoplus_ai_cleanup' );
}
```

---

### 第 5 天：FREE AI 功能

#### 5.1 實作 `class-sgoplus-fs-ai-features.php`（1.5 天）
**職責**：FREE 版 AI 功能實現

**關鍵方法**：
```php
class SGOplus_FS_AI_Features {
    public function __construct( 
        SGOplus_FS_AI_Engine $engine,
        SGOplus_FS_AI_Cache $cache
    )
    
    // 描述生成（手動觸發）
    public function generate_description( 
        int $post_id 
    ): string|WP_Error
    
    // 文件分類（標籤建議）
    public function classify_file( 
        int $post_id 
    ): array|WP_Error                                     // 返回 ['tags' => [...], 'confidence' => 0.9]
    
    // 搜尋增強（語意擴展）
    public function enhance_search_query( 
        string $query 
    ): array|WP_Error                                     // 返回 ['keywords' => [...]]
}
```

**提示詞範例**：
```php
// 描述生成
$prompt = sprintf(
    "根據以下資訊生成 50-150 字的專業中文文件描述（勿重複檔名）：\n" .
    "檔名：%s\n" .
    "類型：%s\n" .
    "大小：%s",
    esc_html( $file->post_title ),
    get_post_meta( $post_id, '_sgoplus_file_type', true ),
    size_format( (int) get_post_meta( $post_id, '_sgoplus_file_size', true ) )
);

// 分類建議
$prompt = sprintf(
    "根據檔名、類型建議最適合的 5 個分類標籤。可選：財務、法律、技術、營銷、人力資源、運營、其他\n" .
    "檔名：%s\nJSON 格式：{\"tags\": [\"分類1\"], \"confidence\": 0.9}",
    esc_html( $file->post_title )
);

// 搜尋增強
$prompt = sprintf(
    "將以下搜尋意圖擴展為 8 個相關關鍵詞（JSON）：「%s」\n" .
    "格式：{\"keywords\": [\"詞1\", \"詞2\"]}",
    esc_attr( $query )
);
```

---

### 第 6.5 天：前端 UI + Abilities API

#### 6.5.1 Abilities API 後端註冊
```php
// 在 class-sgoplus-fs-settings.php 或新檔 init hook 中
add_action( 'init', function() {
    if ( ! function_exists( 'wp_register_ability' ) ) {
        return;
    }
    
    // 註冊 FREE/PRO Gate 能力
    wp_register_ability( 'sgoplus_pro_ai', [
        'callback' => fn() => class_exists( 'SGOplus_FS_Pro' ) 
            && function_exists( 'sgoplus_fs_is_pro_active' )
            && sgoplus_fs_is_pro_active(),
    ] );
} );
```

#### 6.5.2 建立 `assets/ai-panel.js` 框架
```javascript
/**
 * 文件編輯頁 AI 建議面板
 * - 手動觸發「產生描述」按鈕
 * - FREE：描述、分類、搜尋
 * - PRO：進階分析
 */

import { useState } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { store as abilitiesStore } from '@wordpress/core-abilities';
import { Button, Spinner } from '@wordpress/components';

export const AIPanel = ({ postId }) => {
    const [ loading, setLoading ] = useState( false );
    const [ description, setDescription ] = useState( '' );

    const canUseProAI = useSelect(
        ( select ) => select( abilitiesStore ).getAbility( 'sgoplus_pro_ai' ),
        []
    );

    const handleGenerateDescription = async () => {
        setLoading( true );
        try {
            const response = await wp.apiFetch( {
                path: `/sgoplus-ai/v1/generate-description/${ postId }`,
                method: 'POST',
            } );
            setDescription( response.description );
        } catch ( error ) {
            console.error( 'AI generation failed:', error );
        } finally {
            setLoading( false );
        }
    };

    return (
        <div className="sgoplus-ai-panel">
            <h3>✨ AI 協助</h3>
            <Button 
                isPrimary
                disabled={ loading }
                onClick={ handleGenerateDescription }
            >
                { loading ? <Spinner /> : '產生描述' }
            </Button>
            
            { description && (
                <div className="ai-result">
                    { description }
                </div>
            ) }

            { canUseProAI && (
                <section className="pro-features">
                    <h4>進階分析（PRO）</h4>
                    {/* PRO 功能按鈕 */}
                </section>
            ) }
        </div>
    );
};
```

---

### 第 8 天：REST API 端點

#### 8.1 建立 REST 路由（在 class-sgoplus-fs-settings.php 或新檔）
```php
add_action( 'rest_api_init', function() {
    // 產生描述
    register_rest_route( 'sgoplus-ai/v1', '/generate-description/(?P<id>\d+)', [
        'methods'             => 'POST',
        'callback'            => 'sgoplus_fs_rest_generate_description',
        'permission_callback' => function( WP_REST_Request $request ) {
            $post_id = (int) $request['id'];
            return current_user_can( 'edit_post', $post_id );
        },
    ] );

    // 分類建議
    register_rest_route( 'sgoplus-ai/v1', '/classify/(?P<id>\d+)', [
        'methods'             => 'POST',
        'callback'            => 'sgoplus_fs_rest_classify_file',
        'permission_callback' => fn( $request ) => 
            current_user_can( 'edit_post', (int) $request['id'] ),
    ] );

    // 搜尋增強
    register_rest_route( 'sgoplus-ai/v1', '/enhance-search', [
        'methods'             => 'POST',
        'callback'            => 'sgoplus_fs_rest_enhance_search',
        'args'                => [
            'query' => [ 'type' => 'string', 'required' => true ],
        ],
        'permission_callback' => fn() => current_user_can( 'read_private_posts' ),
    ] );
} );

// 回調實現
function sgoplus_fs_rest_generate_description( WP_REST_Request $request ) {
    $post_id = (int) $request['id'];
    $features = new SGOplus_FS_AI_Features( /* ... */ );
    $result = $features->generate_description( $post_id );
    
    return is_wp_error( $result ) 
        ? new WP_REST_Response( [ 'error' => $result->get_error_message() ], 400 )
        : new WP_REST_Response( [ 'description' => $result ], 200 );
}
```

---

## 實作清單

### Week 1（2026-06-12 ~ 2026-06-19）
- [ ] 第 1 天：建立資料庫表
  - [ ] 在 activation hook 中新增 `wp_sgoplus_ai_cache` 表
  - [ ] 在 activation hook 中新增 `wp_sgoplus_ai_usage` 表
  
- [ ] 第 2-3 天：`class-sgoplus-fs-ai-engine.php`
  - [ ] Connectors API 可用性檢查
  - [ ] `wp_ai_client_prompt()` 封裝
  - [ ] 錯誤處理與日誌
  - [ ] 單元測試

- [ ] 第 4 天：`class-sgoplus-fs-ai-cache.php`
  - [ ] 快取讀寫邏輯
  - [ ] 用量追蹤
  - [ ] 自動清理任務

- [ ] 第 5 天：`class-sgoplus-fs-ai-features.php`
  - [ ] 描述生成
  - [ ] 文件分類
  - [ ] 搜尋增強

### Week 2（2026-06-20 ~ 2026-06-26）
- [ ] 第 6 天：Abilities API 後端註冊
  - [ ] `wp_register_ability( 'sgoplus_pro_ai' )`
  - [ ] 設定面板中顯示能力狀態

- [ ] 第 7 天：`assets/ai-panel.js` 框架
  - [ ] 基本 UI 結構
  - [ ] 按鈕狀態管理
  - [ ] PRO 功能的條件顯示

- [ ] 第 8 天：REST 端點
  - [ ] `/sgoplus-ai/v1/generate-description/{id}`
  - [ ] `/sgoplus-ai/v1/classify/{id}`
  - [ ] `/sgoplus-ai/v1/enhance-search`

- [ ] 第 9 天：單元測試 + 文件
  - [ ] AI Engine 測試
  - [ ] Cache 測試
  - [ ] Features 集成測試

### Week 2.5（2026-06-27 ~ 2026-07-07）
- [ ] 第 10-14 天：PRO 版整合 + 優化
  - [ ] `class-sgoplus-fs-ai-pro.php`（進階分析）
  - [ ] 全功能測試
  - [ ] 效能最佳化

---

## 檔案清單

| 檔案 | 狀態 | 備註 |
|------|------|------|
| `includes/class-sgoplus-fs-ai-engine.php` | 待建 | 2 天 |
| `includes/class-sgoplus-fs-ai-cache.php` | 待建 | 1 天 |
| `includes/class-sgoplus-fs-ai-features.php` | 待建 | 1.5 天（FREE） |
| `includes/class-sgoplus-fs-ai-pro.php` | 待建 | 1.5 天（PRO） |
| `assets/ai-panel.js` | 待建 | 1 天 |
| `assets/ai-panel.css` | 待建 | 0.5 天 |
| `PHASE-1-RESEARCH.md` | ✅ 已完成 | 參考文件 |

---

## 風險與緩解

| 風險 | 緩解策略 |
|------|---------|
| `wp_ai_client_prompt()` API 變更 | 基於 Phase 1 研究最新版本實作，有變化時快速調整 |
| Connector 不可用 | 降級模式完全支援，UI 隱藏，無 API 呼叫 |
| 快取過期邏輯出錯 | 編寫完整的單元測試，驗證 TTL 機制 |
| 性能問題（AJAX 阻塞） | 使用同步呼叫（用戶已接受），設定合理超時 |

---

**準備狀態**: ✅ 可開始 Phase 2 實作  
**下一步**: 開始第 1 天（資料庫表 + AI Engine）
