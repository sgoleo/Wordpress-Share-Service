# Day 6-8 前的檢查清單

**日期**: 2026-06-09  
**Next Phase**: Day 6-8 - Abilities API + REST 端點實裝
**預期工作時間**: 3 天（含整合與測試）

---

## ✅ 環境就緒檢查

### 基礎設施
- [x] AI_Features 類已實裝（Day 5）
- [x] AI_Engine 類已實裝（Day 1）
- [x] AI_Cache 類已實裝（Day 3）
- [x] 資料庫表已建立
- [x] Scheduled cleanup 已配置
- [x] 雙版本同步完成

### 依賴驗證
- [x] WordPress 7.0+ 支援
- [x] PHP 8.0+ 支援
- [x] wp_ai_client_prompt() 可用（WP 7.0+）
- [x] Connectors API 框架就位
- [x] REST API 框架可用（WP 標準）
- [x] React 支援（via @wordpress/element）

### 前置條件
- [x] AI_Features 的三個方法完整且穩定
- [x] 快取機制驗證無誤
- [x] 錯誤處理完備

---

## 🎯 Day 6-8 實裝計劃

### 階段分解

**Day 6**: Abilities API 後端註冊
- 建立 `class-sgoplus-fs-ai-abilities.php`
- 向 WordPress 7.0 Abilities API 註冊三個功能
- 權限檢查邏輯

**Day 7**: REST API 端點
- 建立 `class-sgoplus-fs-ai-rest.php`
- 三個 POST 端點
- 輸入驗證和速率限制

**Day 8**: 前端整合
- 建立 `assets/ai-panel.js` React 元件
- 在媒體庫中新增 UI 按鈕
- 結果顯示和用戶互動

---

## 📋 Day 6：Abilities API 後端

### 待建立：`class-sgoplus-fs-ai-abilities.php`

**預期大小**: ~200-300 行 PHP  
**預期工作時間**: 1 天

#### 任務

```php
// 需要實裝的類：
class AI_Abilities {
    
    public function __construct() {
        add_action( 'wp_loaded', [ $this, 'register_abilities' ] );
    }

    public function register_abilities() {
        // 向 WordPress 7.0 Abilities API 註冊
        wp_register_ability( 'sgoplus/generate-description', ... );
        wp_register_ability( 'sgoplus/classify-file', ... );
        wp_register_ability( 'sgoplus/enhance-search', ... );
    }

    public function can_generate_description( $post_id ): bool {
        // 權限檢查：可編輯文章
    }

    public function can_classify_file( $post_id ): bool {
        // 權限檢查：可編輯文章
    }

    public function can_enhance_search(): bool {
        // 權限檢查：可讀
    }
}
```

#### 關鍵考量

- 權限檢查（edit_post, read）
- 功能可用性檢查（AI_Engine->is_available()）
- Abilities API 作用域定義
- 在 Media Modal 和 Edit Post 中正確展示

---

## 📋 Day 7：REST API 端點

### 待建立：`class-sgoplus-fs-ai-rest.php`

**預期大小**: ~400-500 行 PHP  
**預期工作時間**: 1 天

#### 三個 REST 端點

##### 1. Generate Description
```
POST /wp-json/sgoplus-ai/v1/generate-description

請求：
{
    "post_id": 123
}

回應（200）：
{
    "success": true,
    "description": "生成的描述...",
    "model": "claude-opus-4.6"
}

回應（400）：
{
    "success": false,
    "error": "AI 服務未設定",
    "code": "ai_not_available"
}
```

**驗證**:
- post_id 是整數
- 用戶可編輯該文章
- AI 服務可用

---

##### 2. Classify File
```
POST /wp-json/sgoplus-ai/v1/classify-file

請求：
{
    "post_id": 123
}

回應（200）：
{
    "success": true,
    "tags": ["技術", "文檔", "開發"],
    "confidence": 0.85,
    "model": "claude-opus-4.6"
}

回應（400）：
{
    "success": false,
    "error": "無法解析 AI 結果",
    "code": "invalid_classification_format"
}
```

**驗證**:
- post_id 是整數
- 用戶可編輯該文章

---

##### 3. Enhance Search
```
POST /wp-json/sgoplus-ai/v1/enhance-search

請求：
{
    "query": "PDF 檔案"
}

回應（200）：
{
    "success": true,
    "original_query": "PDF 檔案",
    "keywords": ["文件", "檔案", "資料", "文檔", ...],
    "model": "claude-opus-4.6"
}

回應（400）：
{
    "success": false,
    "error": "搜尋字串不能為空",
    "code": "empty_query"
}
```

**驗證**:
- query 不為空
- 用戶可讀（無特殊權限需要）

---

#### REST 端點實裝模式

```php
class AI_REST {
    
    public function __construct() {
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    public function register_routes() {
        register_rest_route( 'sgoplus-ai/v1', '/generate-description', [
            'methods' => 'POST',
            'callback' => [ $this, 'generate_description' ],
            'permission_callback' => [ $this, 'check_edit_post' ],
            'args' => [
                'post_id' => [
                    'type' => 'integer',
                    'required' => true,
                ],
            ],
        ]);
        
        // 其他端點類似...
    }

    public function check_edit_post( WP_REST_Request $request ): bool {
        $post_id = $request->get_param( 'post_id' );
        return current_user_can( 'edit_post', $post_id );
    }

    public function generate_description( WP_REST_Request $request ) {
        $post_id = $request->get_param( 'post_id' );
        
        $features = new AI_Features();
        $result = $features->generate_description( $post_id );

        if ( is_wp_error( $result ) ) {
            return [
                'success' => false,
                'error' => $result->get_error_message(),
                'code' => $result->get_error_code(),
            ];
        }

        return [
            'success' => true,
            'description' => $result,
            'model' => 'claude-opus-4.6', // 或從 API 回應提取
        ];
    }
}
```

#### 關鍵特性

- ✓ 準確的權限檢查
- ✓ 請求參數驗證
- ✓ 統一的回應格式
- ✓ 完整的錯誤處理
- ✓ CORS 支援（WordPress 預設）
- ✓ Nonce 保護（wp_rest 前綴）

---

## 📋 Day 8：前端整合

### 待建立：`assets/ai-panel.js`

**預期大小**: ~300-400 行 JavaScript/React  
**預期工作時間**: 1 天

#### React 元件結構

```javascript
// assets/ai-panel.js

import { Button, Spinner, Notice } from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { useState } from '@wordpress/element';

export default function AIPanelComponent( { post_id } ) {
    const [ isLoading, setIsLoading ] = useState( false );
    const [ result, setResult ] = useState( null );
    const [ error, setError ] = useState( null );

    // 三個核心方法：
    // - handleGenerateDescription()
    // - handleClassifyFile()
    // - handleEnhanceSearch()
}
```

#### 集成點

##### 在媒體庫模態中
```javascript
// wp_localize_script 數據
const media_frame = wp.media( {
    title: 'SGOplus File',
    multiple: false,
});

// 在檔案選擇後新增 AI 按鈕
media_frame.on( 'select', function() {
    const attachment = media_frame.state().get( 'selection' ).first();
    // 顯示 AI_Panel 元件
} );
```

##### 在檔案編輯頁面
```javascript
// wp_enqueue_script 依賴
// [ 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch' ]

// 在 #post 編輯器中插入面板
const container = document.getElementById( 'ai-panel-container' );
root.render( <AIPanelComponent postId={postId} /> );
```

#### UI 元件

| 元件 | 用途 |
|------|------|
| Button | 三個操作按鈕（生成、分類、搜尋） |
| Spinner | 加載中指示器 |
| Notice | 成功/錯誤訊息 |
| TextControl | 搜尋查詢輸入（可選） |
| Panel | 結果顯示區域 |

#### 交互流程

```
1. 用戶點擊「AI 生成」按鈕
   ↓
2. 顯示 Spinner（加載中）
   ↓
3. 發送 REST API 請求
   - POST /wp-json/sgoplus-ai/v1/generate-description
   - 含 post_id 和 nonce
   ↓
4. 等待 API 回應（3-5 秒）
   ↓
5. 成功：顯示結果和「複製」按鈕
   失敗：顯示 Notice 和錯誤訊息
```

---

## 🔌 與前一天的整合

### Day 6 完成後
- Abilities 已註冊
- Media UI 中出現「Generate」按鈕
- 權限檢查就位

### Day 7 完成後
- REST 端點全部可用
- 可手動測試（curl/Postman）
- 前端可開始製作

### Day 8 完成後
- 用戶界面完整
- 點擊按鈕可生成內容
- 結果實時顯示

---

## 🧪 測試情景

### 場景 1：正常流程
```
1. 編輯文章
2. 點擊「AI 生成描述」按鈕
3. 收到 AI 回應
4. 結果顯示在 UI 中
5. 用戶點擊「複製」或「編輯」
```

**預期結果**: ✅ 描述成功生成並顯示

---

### 場景 2：AI 不可用
```
1. 未設定 Connector
2. 點擊任何 AI 按鈕
3. 捕獲 404 或連線失敗
4. 顯示友好的錯誤訊息
5. 提示設定 Connector
```

**預期結果**: ✅ 優雅降級，用戶知道如何設定

---

### 場景 3：快取命中
```
1. 第一次生成描述（3 秒）
2. 同一檔案第二次點擊
3. 快取直接返回（<100ms）
4. UI 無延遲
```

**預期結果**: ✅ 快取命中，無重複 API 呼叫

---

### 場景 4：權限檢查
```
1. 非編輯者用戶訪問
2. 嘗試調用 REST API
3. 收到 403 Forbidden
4. UI 禁用按鈕
```

**預期結果**: ✅ 權限檢查有效

---

## 📊 性能目標

- **REST 端點響應時間**: < 6 秒（包括 AI API）
- **前端 UI 反應時間**: < 100ms
- **快取命中時間**: < 200ms
- **並發請求**: 支援至少 10 個同時請求

---

## 🚀 部署檢查清單

### 代碼質量
- [ ] PHPDoc 註釋完整
- [ ] JSDoc 註釋完整
- [ ] 無 console.error 殘留
- [ ] 無 TODO 註釋
- [ ] 命名規範統一

### 安全性
- [ ] nonce 驗證就位
- [ ] CSRF 保護（wp_rest）
- [ ] XSS 防護（esc_*）
- [ ] SQL 注入防護（prepare）
- [ ] 權限檢查無誤

### 兼容性
- [ ] WordPress 7.0+
- [ ] PHP 8.0+
- [ ] 無舊 jQuery 依賴
- [ ] React Hooks 用法正確
- [ ] 無 browser 相容性問題

### 測試
- [ ] 所有三個端點測試通過
- [ ] UI 互動測試完成
- [ ] 錯誤狀況測試
- [ ] 權限檢查測試
- [ ] 快取命中測試

---

## 📝 檔案清單

### 新增檔案
- `includes/class-sgoplus-fs-ai-abilities.php` (Day 6)
- `includes/class-sgoplus-fs-ai-rest.php` (Day 7)
- `assets/ai-panel.js` (Day 8)
- `assets/ai-panel.css` (Day 8，可選)

### 修改檔案
- `sgoplus-file-share.php` — 新增 require
- `PHASE-2-PROGRESS.md` — 更新進度

---

## 📈 完成標準

✅ Day 6 完成：
- Abilities 已正確註冊
- 權限檢查有效

✅ Day 7 完成：
- 三個端點都能正確回應
- curl 測試通過

✅ Day 8 完成：
- UI 完整，用戶可點擊按鈕
- 結果正確顯示
- 錯誤提示友好

---

## 🔮 Day 9+ 預期

完成 Day 6-8 後，系統將：
- 提供完整的 UI/UX 體驗
- 支援手動觸發 AI 功能
- 整合到 WordPress Media 及 Edit 介面
- 準備好進入 Day 9-14 的 PRO 功能

---

**開始時間**: 2026-06-10（Day 6）  
**預期完成**: 2026-06-12（Day 8）
