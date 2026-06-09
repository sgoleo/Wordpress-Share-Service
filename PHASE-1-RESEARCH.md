# Phase 1 研究總結：WordPress 7.0 AI 整合

**研究完成日期**: 2026-06-09  
**下一步**: Phase 2 實作（2026-06-12 開始）

---

## 1. WP_AI_Client_Prompt_Builder 實現

### 核心入點函數
```php
$builder = wp_ai_client_prompt();  // 返回 WP_AI_Client_Prompt_Builder 實例
```

### 標準用法流程
```php
$builder = wp_ai_client_prompt()
    ->with_text( '提示文字' )                                    // 設定輸入文本
    ->using_temperature( 0.7 )                                  // 調整溫度參數
    ->using_model_preference(                                   // 指定模型偏好順序
        'claude-opus-4.6',
        'gpt-4o',
        'gemini-3.1-pro'
    );

$result = $builder->generate_text_result();                     // 執行呼叫
```

### 關鍵特性
- **方法名命名**：遵循 WordPress snake_case 慣例
- **模型偏好**：`using_model_preference()` 按順序嘗試，若都不可用則自動回退任何相容模型
- **供應商無關**：絕不硬編碼特定供應商，允許使用者在 Settings → Connectors 選擇
- **錯誤處理**：自動將 SDK 異常轉換為 `WP_Error` 物件

### 支援檢查（無 API 呼叫）
```php
$is_available = wp_ai_client_prompt()
    ->with_text( 'test' )
    ->is_supported_for_image_generation();  // 返回 true/false
```

**用途**：在 UI 中顯示/隱藏功能按鈕，不消耗 API 配額

---

## 2. Connectors API（AI 提供商管理）

### 介紹
- 統一管理 AI 提供商（Anthropic、OpenAI、Google 等）
- 使用者在 **Settings → Connectors** 設定 API 金鑰
- **外掛不應自行管理原始 API 金鑰**，由 WordPress 統一處理

### 核心 Hook：wp_connectors_init
```php
add_action( 'wp_connectors_init', function ( WP_Connector_Registry $registry ) {
    // 此時所有內建和自動發現的連接器已註冊
    
    if ( $registry->is_registered( 'anthropic' ) ) {
        $connector = $registry->unregister( 'anthropic' );
        $connector['description'] = '自訂描述';
        $registry->register( 'anthropic', $connector );
    }
} );
```

### Registry 方法（在 wp_connectors_init 內可用）
| 方法 | 用途 |
|------|------|
| `register( $id, $args )` | 新增連接器 |
| `unregister( $id )` | 移除並返回資料 |
| `is_registered( $id )` | 檢查是否存在 |
| `get_registered( $id )` | 取得單個連接器 |
| `get_all_registered()` | 取得所有連接器 |

### 公開 API 函數（init 後可用）
```php
wp_is_connector_registered( 'connector_id' );    // bool
wp_get_connector( 'connector_id' );              // array
wp_get_connectors();                            // array (鍵值為 connector_id)
```

### API 金鑰儲存優先級
1. **環境變數**（例：`ANTHROPIC_API_KEY`）最優
2. **PHP 常數**（`define()` 定義）次優
3. **資料庫設定**（最後備選）：`connectors_{$provider_type}_{$provider_id}_api_key`

**重要**：資料庫金鑰未加密，但 UI 中被遮蔽

### Connector 元資料結構
```php
$connector = [
    'name'           => 'Anthropic',                        // 顯示名稱
    'description'    => '使用 Claude AI',                   // 簡短說明
    'logo_url'       => 'https://example.com/logo.png',   // 視覺識別
    'type'           => 'ai_provider',                      // 類別
    'authentication' => [                                   // 認證配置
        'method'           => 'api_key',                    // 方法：api_key 或 none
        'credentials_url'  => 'https://example.com/api',   // 取得金鑰的連結
        'setting_name'     => 'anthropic_api_key',         // 資料庫設定鍵名
    ],
    'plugin'         => [                                   // 可選：外掛資訊
        'file' => 'my-plugin/my-plugin.php',               // 相對於 plugins 目錄
    ],
];
```

---

## 3. @wordpress/core-abilities（前端能力 Gate）

### 兩個互補套件
| 套件 | 用途 |
|------|------|
| `@wordpress/abilities` | 純狀態管理，無 WordPress 依賴 |
| `@wordpress/core-abilities` | 整合層，自動透過 REST 取得伺服器側能力 |

### 後端能力註冊
```php
add_action( 'init', function () {
    if ( function_exists( 'wp_register_ability' ) ) {
        wp_register_ability( 'sgoplus_pro_ai', [
            'callback' => fn() => sgoplus_fs_is_pro_active(),  // 返回 true/false
        ] );
    }
} );
```

### 前端使用（React）
```javascript
import { useSelect } from '@wordpress/data';
import { store as abilitiesStore } from '@wordpress/core-abilities';

export const AIPanel = () => {
    const canUseProAI = useSelect(
        ( select ) => select( abilitiesStore ).getAbility( 'sgoplus_pro_ai' )
    );

    return (
        <div>
            <BasicAIButtons />
            { canUseProAI && <ProAIButtons /> }
        </div>
    );
};
```

### 自訂能力註冊（進階）
```javascript
import { registerAbility } from '@wordpress/abilities';

registerAbility( {
    name: 'my-plugin/create-item',
    label: 'Create Item',
    description: 'Creates a new item',
    category: 'my-plugin-actions',
    input_schema: {
        type: 'object',
        properties: {
            title: { type: 'string', minLength: 1 },
            content: { type: 'string' },
        },
        required: [ 'title' ],
    },
    callback: async ( { title, content } ) => {
        // 執行邏輯
        return { id: 123, title };
    },
} );
```

### 查詢和執行能力
```javascript
import { getAbilities, getAbility, executeAbility } from '@wordpress/abilities';

const abilities = getAbilities();
const single = getAbility( 'my-plugin/create-item' );
const result = await executeAbility( 'my-plugin/create-item', {
    title: 'New Item',
    content: 'Content',
} );
```

---

## 4. DataViews Activity Layout

### 新增版面配置（WordPress 7.0）
```javascript
const view = {
    type: 'activity',          // 新的 Activity 版面配置
    perPage: 20,
    page: 1,
    sort: {
        field: 'date',
        direction: 'desc',
    },
};
```

### defaultLayouts 結構
```javascript
const defaultLayouts = {
    table:       { /* 表格配置 */ },
    grid:        { /* 網格配置 */ },
    list:        { /* 列表配置 */ },
    activity:    { /* 活動軸配置 */ },      // 新增
    pickerTable: { /* 選擇器表格 */ },
    pickerGrid:  { /* 選擇器網格 */ },
};
```

### Activity Layout 用途
- 時間軸樣式的數據顯示
- 適合顯示下載日誌、更新歷史等時間序列事件
- 支援日期範圍過濾

---

## 5. AI 整合降級策略

### Connector 未設定
```
→ 隱藏 AI UI 元件
→ 顯示「前往 Settings → Connectors 設定提供商」提示
```

### AI 呼叫失敗（WP_Error）
```
→ 記錄至 debug.log
→ 不顯示錯誤給使用者
→ 文件正常保存（無 AI 描述）
```

### 月度配額超限
```
→ 停止 AI 呼叫
→ 顯示管理員通知（本月額度已用盡）
```

---

## 6. Phase 2 實作方向確認

### FREE 版功能（優先）
1. **`class-sgoplus-fs-ai-engine.php`**
   - Connectors API 檢查
   - `wp_ai_client_prompt()` 封裝
   - 錯誤處理 + 降級邏輯

2. **`class-sgoplus-fs-ai-cache.php`**
   - 結果快取（描述 30 天、分類 7 天、搜尋 1 小時）
   - 用量追蹤存入 `wp_sgoplus_ai_usage` 表

3. **`class-sgoplus-fs-ai-features.php`**
   - `generate_description( $post_id )`（手動觸發）
   - `classify_file( $post_id )`（文件分類）
   - `enhance_search_query( $query )`（搜尋增強）

4. **`ai-panel.js`** + **Abilities API**
   - 使用 `@wordpress/core-abilities` 作 FREE/PRO 能力 Gate

### PRO 版功能（基於 FREE）
1. **`class-sgoplus-fs-ai-pro.php`**
   - `analyze_content( $post_id )`（進階分析）
   - 呼叫 FREE 基礎方法並增強

### 資料庫（2 張表）
```sql
wp_sgoplus_ai_cache    -- 快取 + 用戶反饋
wp_sgoplus_ai_usage    -- 月度用量追蹤
```

---

## 7. 關鍵設計決策

✅ **已確認**：
- 使用 `wp_ai_client_prompt()` 作統一入點
- Connectors API 由 WordPress 管理金鑰，外掛無需自行持有
- `@wordpress/core-abilities` 作前端 FREE/PRO Gate
- 降級模式完全支援（AI 不可用時系統正常運作）
- 模型偏好使用數組，讓 WordPress 自動回退

⚠️ **待驗證**（Phase 2 初期）：
- Activity Layout 在實際 DataViews 中的欄位配置
- `is_supported_for_*()` 方法的完整清單
- AI 結果格式（是否有內建驗證？）

---

## 8. 參考資源

- [WordPress AI Client 開發指南](https://developer.wordpress.org/news/2026/05/how-to-build-an-image-generation-plugin-with-the-wordpress-ai-client/)
- [Connectors API 介紹](https://make.wordpress.org/core/2026/03/18/introducing-the-connectors-api-in-wordpress-7-0/)
- [Abilities API 說明](https://make.wordpress.org/core/2026/03/24/client-side-abilities-api-in-wordpress-7-0/)
- [DataViews 7.0 更新](https://make.wordpress.org/core/2026/03/04/dataviews-dataform-et-al-in-wordpress-7-0/)

---

**狀態**: ✅ 研究完成，準備進入 Phase 2 實作
