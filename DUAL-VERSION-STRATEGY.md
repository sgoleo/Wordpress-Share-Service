# 双版本协调开发策略

## 📌 版本架构

### 📦 FREE 版本
**路径**: `C:\Users\dev\Programing\SGOplus-File-Share Free`  
**仓库**: 
- origin: `https://github.com/sgoleo/SGOplus-WP-Share.git`
- upstream: `https://github.com/sgoleo/Wordpress-Share-Service.git`
**分支**: `feature/wordpress-7.0-compat`  
**可见内容**: 仅 FREE 功能

### 📦 PRO 版本
**路径**: `C:\Users\dev\Programing\SGOplus-File-Share`  
**仓库**: `https://github.com/sgoleo/SGOplus-File-Share.git` (私密)  
**分支**: `main`  
**可见内容**: FREE 功能 + PRO 功能

---

## 🎯 开发策略原则

### 1️⃣ **代码共享**
```
FREE 版本
  ├─ 核心功能（php类）
  ├─ 前端资源（css/js）
  └─ 配置文件（readme等）
        ↓
    可复制到 PRO 版本
        ↓
PRO 版本
  ├─ 核心功能（php类）+ FREE 部分
  ├─ 扩展功能（php类）+ PRO 部分
  ├─ 前端资源 + PRO 扩展
  └─ 配置文件 + PRO 说明
```

### 2️⃣ **开发流程**

```
开发周期:

1️⃣ FREE 版本先开发
   ├─ 核心功能和 API
   ├─ 测试和验证
   └─ 文档完整

2️⃣ 从 FREE 复制到 PRO
   ├─ 复制核心文件
   ├─ 合并 PRO 功能
   ├─ 集成和测试
   └─ 修复冲突

3️⃣ PRO 版本独立功能
   ├─ PRO 特定功能
   ├─ 高级 API
   ├─ 性能优化
   └─ 企业功能
```

### 3️⃣ **文件分类**

#### 🔄 共享文件（FREE 和 PRO 都有）
```
✓ includes/class-sgoplus-fs-activator.php
✓ includes/class-sgoplus-fs-cpt.php
✓ includes/class-sgoplus-fs-shortcode.php
✓ includes/class-sgoplus-fs-downloader.php
✓ includes/class-sgoplus-fs-settings.php（核心部分）
✓ assets/sgoplus-fs-public.css
✓ assets/sgoplus-fs-public.js
✓ assets/sgoplus-fs-admin.css
✓ assets/sgoplus-fs-admin.js
✓ readme.txt（核心部分）
```

#### 🔐 PRO 独占文件（仅 PRO 版本）
```
✗ includes/class-sgoplus-fs-pro-features.php
✗ includes/class-sgoplus-fs-data-views.php
✗ includes/class-sgoplus-fs-rest-api.php
✗ includes/class-sgoplus-fs-analytics.php
✗ assets/sgoplus-fs-pro-*.css/js
✗ 文档中的 PRO 特定内容
```

#### 🚫 FREE 版本不能有
```
✗ 任何 PRO 功能代码
✗ 任何 license 验证代码
✗ 任何高级功能引用
✗ PRO 仓库链接或信息
```

---

## 📋 开发计划

### v1.3.0 开发时间表

#### FREE 版本开发
```
第 1-2 周: Phase 2 & 3 优化
  ├─ Admin UI 优化
  ├─ 性能和安全改进
  └─ 充分测试

第 3 周: Phase 4 & 5
  ├─ 新特性评估
  ├─ 最终发布准备
  └─ 文档完成

发布: v1.3.0 FREE
```

#### PRO 版本开发
```
第 2 周开始 (FREE v1.3.0 beta 后)
  ├─ 合并 FREE v1.3.0 代码
  ├─ 集成 PRO 功能
  ├─ 高级功能开发
  └─ PRO 特定测试

发布: v1.3.0 PRO（在 FREE 之后 1-2 周）
```

### v1.4.0 开发时间表

#### FREE 版本
```
Phase 1: 研究规划 (1 周)
Phase 2: 核心开发 (3-4 周)
Phase 3: 优化调试 (2 周)
Phase 4: 文档发布 (1 周)

发布: v1.4.0 FREE (2026-08-01)
```

#### PRO 版本
```
同时进行（或稍后）:
Phase 1: 研究规划 (1 周)
Phase 2: 核心开发 + PRO 扩展 (3-4 周)
Phase 3: 优化调试 (2 周)
Phase 4: 文档发布 (1 周)

发布: v1.4.0 PRO (2026-08-15)
```

---

## 🔄 代码同步流程

### 从 FREE → PRO 的流程

#### Step 1: 在 FREE 版本完成功能
```bash
cd "C:\Users\dev\Programing\SGOplus-File-Share Free"
# 开发、测试、提交
git commit -m "feat: new feature"
```

#### Step 2: 在 PRO 版本更新核心代码
```bash
cd "C:\Users\dev\Programing\SGOplus-File-Share"

# 方法 A: 手动复制和合并（推荐）
# 1. 复制共享文件
cp -r ../SGOplus-File-Share\ Free/includes/*.php includes/
cp -r ../SGOplus-File-Share\ Free/assets/*.css assets/
cp -r ../SGOplus-File-Share\ Free/assets/*.js assets/

# 2. 检查合并冲突（如果有 PRO 特定内容）
# 3. 保留 PRO 功能代码
# 4. 测试集成
# 5. 提交：git commit -m "chore: sync from FREE v1.x.x"

# 方法 B: Git patch（如果简单改动）
# cd ../SGOplus-File-Share\ Free
# git format-patch HEAD~1..HEAD -o /tmp/patches
# cd ../SGOplus-File-Share
# git apply /tmp/patches/*.patch
```

#### Step 3: 在 PRO 版本添加 PRO 功能
```bash
# 添加 PRO 独占类文件
# 修改 includes/class-sgoplus-fs-settings.php
# 修改 readme.txt（添加 PRO 说明）
# 添加 PRO 相关文档

git commit -m "feat: add PRO features for v1.x.x"
```

### 重要：检查清单

同步前必须检查：
- [ ] FREE 版本没有 license/PRO 验证代码
- [ ] FREE 版本没有高级功能引用
- [ ] 所有 PRO 功能代码保留在 PRO 版本
- [ ] 两个版本都有独立的文档说明
- [ ] 测试通过

---

## 🚫 禁止事项

### ❌ 在 FREE 版本中做的事

```
✗ 添加任何 PRO 功能代码
✗ 添加 license 验证逻辑
✗ 添加 PRO API 或高级功能
✗ 引用 PRO 仓库
✗ 提及 PRO 版本私密信息
✗ 添加 PRO 特定的 readme 部分
```

### ❌ 在 PRO 版本中做的事

```
✗ 提交到公开仓库（仅私密仓库）
✗ 在 GitHub 上共开源码
✗ 泄露 PRO 功能细节
```

---

## 📄 文档管理

### FREE 版本文档
```
📋 V1.4.0-DEVELOPMENT-PLAN.md
   → 针对 FREE 版本

📋 PROJECT-OVERVIEW.md
   → 项目总体概览

📋 WP7.0-OFFICIAL-GUIDE-ANALYSIS.md
   → WordPress 7.0 兼容性

📋 DUAL-VERSION-STRATEGY.md
   → 两个版本协调（这个文件）
```

### PRO 版本文档
```
应该独立维护：
- PRO 特定的开发计划
- PRO 功能文档
- PRO 版本的 README
- 许可和定价信息
```

---

## 🔐 版本隔离

### 仓库隔离
```
✓ FREE: public (SGOplus-WP-Share, Wordpress-Share-Service)
✓ PRO: private (SGOplus-File-Share)
```

### 代码隔离
```
✓ 共享代码: 核心功能和 API
✓ 专属代码: PRO 功能在单独的类中
✓ 配置隔离: version/功能检测分开
```

### 文档隔离
```
✓ FREE README: 仅 FREE 功能描述
✓ PRO README: FREE + PRO 功能描述
```

---

## 🎯 版本发布流程

### v1.3.0 发布顺序

#### Step 1: FREE v1.3.0 发布
```
1. 完成所有 FREE 开发
2. 充分测试
3. 提交到 FREE 仓库
4. 标记版本: git tag v1.3.0
5. 发布到 WordPress.org
```

#### Step 2: PRO v1.3.0 发布（1-2 周后）
```
1. 合并 FREE v1.3.0 代码
2. 添加 PRO 功能
3. 集成测试
4. 提交到 PRO 仓库
5. 标记版本: git tag v1.3.0-pro
6. 发布给 PRO 用户
```

---

## 📞 工作流提示

### 日常开发

1. **对于核心功能**：在 FREE 版本开发
   ```bash
   cd "C:\Users\dev\Programing\SGOplus-File-Share Free"
   git checkout feature/wordpress-7.0-compat
   # 开发、测试、提交
   ```

2. **对于 PRO 功能**：在 PRO 版本开发
   ```bash
   cd "C:\Users\dev\Programing\SGOplus-File-Share"
   git checkout -b feature/pro-enhancement
   # 开发 PRO 特定功能
   ```

3. **定期同步**
   ```bash
   # 每周或每个功能完成后
   # 从 FREE 复制更新到 PRO
   # 进行集成测试
   ```

### 防止错误

```bash
# 在 FREE 版本提交前检查
cd "C:\Users\dev\Programing\SGOplus-File-Share Free"
grep -r "is_pro\|PRO\|license" includes/*.php | grep -v "sgoplus_fs_is_pro_active"

# 如果有 PRO 代码，不要提交到 FREE！
```

---

## 🔄 版本同步检查清单

在从 FREE 同步到 PRO 时：

- [ ] 复制了所有核心文件
- [ ] 保留了所有 PRO 代码未被覆盖
- [ ] 测试通过
- [ ] 没有合并冲突未解决
- [ ] 文档已更新
- [ ] 版本号一致（除了 PRO 标记）
- [ ] 提交消息清晰

---

## 📊 版本对比表

| 方面 | FREE v1.3.0 | PRO v1.3.0 |
|------|-----------|----------|
| 基础功能 | ✓ 完整 | ✓ 完整 |
| 文件管理 | ✓ 基础 | ✓ 高级 |
| 下载功能 | ✓ 基础 | ✓ 加速 + 高级 |
| Admin UI | ✓ 标准 | ✓ 增强 |
| 日志分析 | ✗ 无 | ✓ PRO |
| 批量操作 | ✗ 无 | ✓ PRO |
| REST API | ✓ 基础 | ✓ 完整 |
| License | ✗ 无 | ✓ 验证 |
| 支持 | 社区 | 专业 |
| 价格 | 免费 | 付费 |

---

## 💡 最佳实践

1. **保持代码同步**：至少每周检查一次共享代码
2. **清晰的提交消息**：标明是 FREE、PRO 还是两个版本
3. **充分的测试**：特别是同步后的集成测试
4. **文档一致性**：确保两个版本的文档不冲突
5. **分支隔离**：PRO 开发在 PRO 仓库，不推送到 FREE

---

**策略制定日期**: 2026-06-09  
**应用版本**: v1.3.0 及以后  
**维护人员**: sgoleo  
**最后更新**: 2026-06-09
