# Day 5 前的檢查清單

**日期**: 2026-06-09  
**Next Phase**: Day 5 - FREE AI 功能實裝

---

## ✅ 環境就緒檢查

### 基礎設施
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
- [x] 命名空間正確：SGOplus\File_Share

### 程式碼品質
- [x] 符合 WordPress 編碼標準
- [x] 使用 snake_case 方法名
- [x] 完整的錯誤處理
- [x] 資料庫查詢準備好（$wpdb->prepare）
- [x] 安全性檢查（sanitize/escape）

---

## 🎯 Day 5 實裝計畫

### 待建立：`class-sgoplus-fs-ai-features.php`

**預期大小**: ~400-500 行 PHP  
**預期工作時間**: 1.5 天（含單元測試）

#### 3 個核心方法

##### 1. `generate_description( $post_id )`
```php
// 手動觸發，用戶點擊「產生描述」按鈕
// 輸入：文章 ID
// 流程：檢查快取 → AI_Engine.call_text_generation() → 儲存快取 → 記錄用量
// 輸出：description 字串或 WP_Error
```

**提示詞**:
```
根據以下資訊生成 50-150 字的專業中文文件描述（勿重複檔名）：
檔名：{filename}
類型：{file_type}
大小：{file_size}
```

**TTL**: 30 天（描述變化不頻繁）

---

##### 2. `classify_file( $post_id )`
```php
// 建議文件分類標籤
// 輸入：文章 ID
// 流程：檢查快取 → AI_Engine.call_classification() → 解析 JSON → 儲存快取
// 輸出：['tags' => [...], 'confidence' => 0.9] 或 WP_Error
```

**提示詞**:
```
根據檔名、類型建議最適合的 5 個分類標籤。
可選：財務、法律、技術、營銷、人力資源、運營、其他

檔名：{filename}

請以 JSON 格式返回：
{"tags": ["分類1", "分類2", ...], "confidence": 0.9}
```

**TTL**: 7 天（使用者可能修改分類）

---

##### 3. `enhance_search_query( $query )`
```php
// 搜尋語意擴展
// 輸入：搜尋字串
// 流程：檢查快取 → AI_Engine.call_classification() → 解析 JSON → 返回
// 輸出：['keywords' => [...]] 或 WP_Error
```

**提示詞**:
```
將以下搜尋意圖擴展為相關關鍵詞陣列（JSON 格式，最多 8 個）：
「{query}」

格式：{"keywords": ["詞1", "詞2"]}
```

**TTL**: 1 小時（搜尋結果變化較快）

---

## 🔌 與現有類的整合

### 與 AI_Engine 整合
```php
$engine = new AI_Engine();

// 檢查可用性
if ( ! $engine->is_available() ) {
    return new WP_Error( 'ai_not_available', '...' );
}

// 呼叫文本生成
$result = $engine->call_text_generation( $prompt, ['claude-opus-4.6', 'gpt-4o'] );

// 呼叫分類
$result = $engine->call_classification( $prompt );
```

### 與 AI_Cache 整合
```php
$cache = new AI_Cache();

// 取得快取
$cached = $cache->get( $post_id, 'description' );
if ( null !== $cached ) {
    return $cached;  // 命中快取
}

// 存入快取
$cache->set( $post_id, 'description', $ai_output, $model );

// 記錄用量
$cache->log_usage( 'anthropic', $input_tokens, $output_tokens );
```

---

## 📋 實裝檢查清單

### 代碼實裝
- [ ] 建立 `class-sgoplus-fs-ai-features.php`
- [ ] 實裝 `__construct()` 並注入依賴
- [ ] 實裝 `generate_description()`
  - [ ] 快取檢查
  - [ ] AI_Engine 呼叫
  - [ ] 結果 sanitize
  - [ ] 快取存入
  - [ ] 用量記錄
- [ ] 實裝 `classify_file()`
  - [ ] 快取檢查
  - [ ] AI_Engine 呼叫
  - [ ] JSON 解析
  - [ ] 快取存入
  - [ ] 用量記錄
- [ ] 實裝 `enhance_search_query()`
  - [ ] 快取檢查
  - [ ] AI_Engine 呼叫
  - [ ] JSON 解析
  - [ ] 快取存入

### 整合步驟
- [ ] 在主外掛檔案新增 require
- [ ] 在 init hook 中實例化
- [ ] 測試與 AI_Engine 的整合
- [ ] 測試與 AI_Cache 的整合

### 單元測試
- [ ] 測試 generate_description()
  - [ ] 正常情況
  - [ ] AI 不可用
  - [ ] 快取命中
- [ ] 測試 classify_file()
  - [ ] JSON 解析成功
  - [ ] JSON 解析失敗
- [ ] 測試 enhance_search_query()

### 文件
- [ ] 更新 PHASE-2-PROGRESS.md
- [ ] 更新 git 提交訊息

---

## 🔒 安全檢查清單

- [ ] 輸入驗證：`sanitize_text_field()`
- [ ] 輸出過濾：`sanitize_textarea_field()`
- [ ] SQL 準備好語句：`$wpdb->prepare()`
- [ ] 用戶授權檢查（如需要）
- [ ] 錯誤日誌不洩露敏感信息

---

## 🧪 測試情景

### 場景 1：正常流程
```
1. 管理員編輯檔案
2. 點擊「產生描述」按鈕
3. AI 調用 → 快取存入
4. 結果顯示在頁面
5. 用量記錄到資料庫
```

**預期結果**: ✅ 描述生成成功

---

### 場景 2：快取命中
```
1. 同一檔案第二次生成
2. 直接從快取讀取
3. 無 API 呼叫
4. 瞬間返回結果
```

**預期結果**: ✅ 命中率上升，無重複呼叫

---

### 場景 3：AI 不可用
```
1. 未設定 Connector
2. 點擊「產生描述」
3. 捕獲 WP_Error
4. 顯示用戶友好信息
```

**預期結果**: ✅ 優雅降級，提示設定

---

## 📊 性能目標

- **描述生成響應時間**: < 5 秒（包括 API 呼叫）
- **快取命中時間**: < 100 毫秒
- **快取命中率**: > 70%（第 7 天後）
- **資料庫查詢**: < 10ms（已索引）

---

## 🚀 Ready to Start?

**前置條件检查**：
- [x] AI_Engine 完整且穩定
- [x] AI_Cache 完整且穩定
- [x] 資料庫表已建立
- [x] 雙版本同步

**狀態**: ✅ **已準備好進行 Day 5 實裝**

---

**開始時間**: 應該設定為 2026-06-10（Day 5）  
**預期完成**: 2026-06-12（包含 1 小時測試）

