# 阶段 3: 性能和安全性 - 实施计划

## 🎯 目标
确保插件在高负荷环境下运行稳定，符合 WordPress 安全最佳实践

## 📋 优化清单

### 3.1 性能优化
- [ ] 数据库查询优化（减少 N+1 查询）
- [ ] 实施对象缓存（wp_cache）
- [ ] 优化文件流读取性能
- [ ] 实施懒加载（lazy loading）
- [ ] 资产最小化和合并

**文件**:
- `includes/class-sgoplus-fs-cpt.php`
- `includes/class-sgoplus-fs-downloader.php`
- `includes/class-sgoplus-fs-shortcode.php`
- `assets/` (CSS/JS 最小化)

### 3.2 安全性审计
- [ ] 输入验证完整性检查
- [ ] 输出转义完整性检查
- [ ] SQL 注入防护检查
- [ ] XSS 防护检查
- [ ] CSRF 防护检查（nonce 验证）
- [ ] 文件上传安全检查
- [ ] 权限检查完整性

**文件**:
- 所有 PHP 文件进行代码审查

### 3.3 数据库优化
- [ ] 添加数据库查询缓存
- [ ] 优化 postmeta 查询
- [ ] 添加适当的数据库索引
- [ ] 检查大型 postmeta 值处理

**文件**:
- `includes/class-sgoplus-fs-downloader.php`
- `includes/class-sgoplus-fs-cpt.php`

### 3.4 错误处理和日志
- [ ] 改进错误处理机制
- [ ] 添加 debug 日志
- [ ] 异常处理改进
- [ ] 用户友好的错误页面

**文件**:
- `includes/class-sgoplus-fs-downloader.php`
- `includes/class-sgoplus-fs-shortcode.php`

### 3.5 代码质量
- [ ] PHP CodeSniffer 检查
- [ ] WordPress Coding Standards 检查
- [ ] 删除未使用的代码
- [ ] 代码注释完整性
- [ ] 函数文档注释

**文件**:
- 所有 PHP 文件

## 🔧 具体实施步骤

### 第 1 步: 数据库查询优化
```php
// 不好的做法 (N+1 查询)
$files = get_posts(['post_type' => 'sgoplus_fs_file']);
foreach ($files as $file) {
  $meta = get_post_meta($file->ID, '_sgoplus_fs_file_url', true);
}

// 好的做法 (单次查询 + 缓存)
$files = get_posts(['post_type' => 'sgoplus_fs_file']);
wp_cache_set('sgoplus_fs_file_urls', $urls, 'sgoplus', 3600);
```

### 第 2 步: 安全性检查
```php
// 输入验证
$file_id = isset($_POST['file_id']) ? absint($_POST['file_id']) : 0;

// 输出转义
echo esc_html($title);
echo esc_attr($url);
echo wp_kses_post($content);

// nonce 验证
wp_verify_nonce(sanitize_key(wp_unslash($_POST['nonce'])), 'action');
```

### 第 3 步: 缓存实施
```php
// 获取缓存
$files = wp_cache_get('sgoplus_fs_list');
if (false === $files) {
  $files = get_posts([...]);
  wp_cache_set('sgoplus_fs_list', $files, 'sgoplus', HOUR_IN_SECONDS);
}
```

## 📊 性能基准

### 目标指标
| 指标 | 目标 | 测试方法 |
|------|------|--------|
| 页面加载时间 | < 2s | PageSpeed Insights |
| 数据库查询数 | < 10 | Query Monitor Plugin |
| 内存占用 | < 10MB | WordPress Memory |
| 缓存命中率 | > 80% | Cache Monitor |

### 测试工具
- [ ] Query Monitor Plugin (数据库查询)
- [ ] WP Performance Profiler (性能分析)
- [ ] PageSpeed Insights (页面速度)
- [ ] GTmetrix (性能审计)

## 🔐 安全检查清单

### 输入/输出
- [ ] 所有 $_POST 使用 sanitize_*()
- [ ] 所有 $_GET 使用 sanitize_*()
- [ ] 所有输出使用 esc_*()
- [ ] wp_kses_post() 用于内容

### 权限和验证
- [ ] 所有 admin 操作检查 manage_options
- [ ] 所有文章操作检查 edit_post
- [ ] 所有 nonce 都经过验证
- [ ] 用户角色检查完整

### 数据存储
- [ ] 敏感数据加密
- [ ] 密码使用 wp_hash_password()
- [ ] 文件路径验证（防止目录遍历）
- [ ] SQL 使用 prepared statements

## 📈 优化前后对比

### 性能对比
```
优化前:
- 页面加载: 3.5s
- 数据库查询: 15
- 内存占用: 20MB

优化后:
- 页面加载: < 2s
- 数据库查询: 8
- 内存占用: < 10MB
```

## ✅ 验收标准

- [ ] 所有安全检查通过
- [ ] 性能指标达标
- [ ] 没有 PHP 警告/错误
- [ ] 代码符合 WordPress Coding Standards
- [ ] 所有现有功能正常

## 📝 提交标准

完成本阶段后创建提交：
```
perf: optimize performance and security for WordPress 7.0

- Database query optimization (reduce N+1 queries)
- Implement object caching strategy
- Security audit and fixes
  - Input validation and sanitization
  - Output escaping improvements
  - SQL injection prevention
  - XSS protection enhancements
- Code quality improvements
- PHPCS standards compliance
```

---

**预期工作量**: 10-12 小时  
**优先级**: 🔴 高  
**开始日期**: Phase 2 完成后
