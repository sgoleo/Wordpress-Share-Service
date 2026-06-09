# WordPress.org 发布指南 - v1.3.0

## 📌 发布前检查清单

在发布到 WordPress.org 前，确保以下所有项目都已完成：

### 代码质量检查
- [x] 代码符合 WordPress 编码标准
- [x] 没有 PHP 错误或警告
- [x] 没有 JavaScript 控制台错误
- [x] 所有函数有文档注释
- [x] 使用了适当的转义函数

### 功能和兼容性
- [x] 所有功能在 WordPress 7.0 上测试通过
- [x] 没有已知的错误
- [x] 向后兼容（v1.2.3 → v1.3.0）
- [x] 没有破坏性变更
- [x] 自动升级可行

### 文件和文档
- [x] readme.txt 已更新
- [x] changelog 完整
- [x] 所有文件都已提交到 Git
- [x] 版本号一致（sgoplus-file-share.php 和 readme.txt）
- [x] 创建了 Git 标签（v1.3.0）

### 安全性
- [x] 安全审计完成
- [x] 没有已知的安全漏洞
- [x] 适当的权限检查
- [x] 输入验证和清理
- [x] 输出转义

---

## 🚀 发布方法

### 方法 A: 自动发布（推荐）

#### 设置前提条件
1. 有 WordPress.org 账户和已发布的插件
2. 生成 WordPress.org "Application Password"
3. GitHub Actions 配置

#### 步骤

**Step 1: 生成 WordPress.org Application Password**

1. 访问 https://profiles.wordpress.org/sgoleo/
2. 登录你的 WordPress.org 账户
3. 转到账户设置 → Application Passwords
4. 创建新的 Application Password 用于"WordPress Plugin Deployment"
5. 复制生成的密码（保安全）

**Step 2: 添加 GitHub Secrets**

1. 进入 GitHub 仓库设置 → Secrets and variables → Actions
2. 添加以下 Secrets：
   - `WORDPRESS_ORG_USERNAME`: 你的 WordPress.org 用户名 (sgoleo)
   - `WORDPRESS_ORG_PASSWORD`: 上面生成的 Application Password

**Step 3: 创建 GitHub Actions 工作流**

见下面的 GitHub Actions 配置部分

**Step 4: 创建 Git 标签并推送**

```bash
# 确保在正确的分支
git checkout main
git pull origin main

# 创建标签（如果还没有）
git tag v1.3.0

# 推送标签到 GitHub
git push origin v1.3.0
```

GitHub Actions 会自动：
1. 检出代码
2. 生成发布包
3. 上传到 WordPress.org SVN
4. 更新插件目录

---

### 方法 B: 手动发布（使用 SVN）

如果没有设置自动化，可以手动使用 SVN 发布。

#### 前提条件
- 安装 SVN（TortoiseSVN 或命令行）
- 有 WordPress.org 插件 slug 和权限

#### 步骤

**Step 1: 检出 WordPress.org SVN 仓库**

```bash
# 设置本地路径
set SVN_PATH=C:\wp-svn\sgoplus-file-share

# 检出 trunk（如果还没有）
svn checkout https://plugins.svn.wordpress.org/sgoplus-file-share/ %SVN_PATH%

# 进入目录
cd %SVN_PATH%
```

**Step 2: 更新 trunk 目录**

```bash
# 删除旧的 trunk 文件
cd trunk
del /s /q *

# 从 Git 仓库复制新文件
xcopy "C:\Users\dev\Programing\SGOplus-File-Share Free\*" trunk\ /E /I /Y

# 排除 .distignore 中的文件
# 手动删除不需要的文件（.git, *.md, .github, 等）
```

**Step 3: 创建标签目录**

```bash
# 进入 tags 目录
cd ..\tags

# 创建新版本目录
mkdir 1.3.0

# 从 trunk 复制文件到新版本目录
xcopy ..\trunk\* 1.3.0\ /E /I /Y
```

**Step 4: 提交更改**

```bash
# 回到根目录
cd ..

# 检查状态
svn status

# 添加新文件
svn add trunk/*
svn add tags/1.3.0/*

# 提交更改
svn commit -m "Release v1.3.0 - WordPress 7.0 Ready"
```

---

## 🔧 GitHub Actions 工作流配置

创建文件 `.github/workflows/wordpress-release.yml`:

```yaml
name: Deploy to WordPress.org

on:
  push:
    tags:
      - 'v[0-9]+.[0-9]+.[0-9]+'

jobs:
  deploy:
    runs-on: ubuntu-latest
    
    steps:
      - name: Checkout code
        uses: actions/checkout@v3

      - name: WordPress Plugin Deploy
        id: deploy
        uses: 10up/action-wordpress-plugin-deploy@stable
        with:
          generate-zip: true
        env:
          SVN_USERNAME: ${{ secrets.WORDPRESS_ORG_USERNAME }}
          SVN_PASSWORD: ${{ secrets.WORDPRESS_ORG_PASSWORD }}

      - name: Upload artifact
        uses: actions/upload-artifact@v3
        with:
          name: sgoplus-file-share
          path: ${{ steps.deploy.outputs.zip-path }}
```

### 工作流说明

- **触发条件**: 当推送匹配 `v*.*.*` 的标签时
- **自动操作**:
  1. 检出代码
  2. 生成插件包
  3. 上传到 WordPress.org SVN
  4. 保存生成的 ZIP 文件

---

## 📝 readme.txt 格式要求

确保 `readme.txt` 符合 WordPress.org 标准：

```
=== Plugin Name ===
Contributors: username
Tags: tag1, tag2, tag3
Requires at least: 6.5
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Short description (max 150 chars)

== Description ==

Full description of the plugin...

== Installation ==

Instructions...

== Changelog ==

= 1.3.0 =
* Changes for this version

= 1.2.3 =
* Changes for previous version
```

### 关键要求
- ✓ `Requires at least` 不能高于最低支持版本
- ✓ `Tested up to` 应该是最新测试的版本
- ✓ `Stable tag` 应该与最新版本匹配
- ✓ `=== Plugin Name ===` 必须完全匹配插件名称
- ✓ 所有链接必须有效

---

## ✅ 发布后验证

发布完成后，验证以下内容：

### WordPress.org 插件页面
- [ ] https://wordpress.org/plugins/sgoplus-file-share/
- [ ] 版本号显示为 1.3.0
- [ ] 描述和截图显示正确
- [ ] 下载链接有效
- [ ] Changelog 显示正确

### 功能验证
- [ ] 插件可以从 WordPress.org 安装
- [ ] 激活后没有错误
- [ ] 所有功能正常工作
- [ ] Admin 页面可访问
- [ ] 快速代码能正确渲染

### 版本信息
- [ ] 插件信息页面显示 v1.3.0
- [ ] readme.txt 版本匹配
- [ ] 更新检查能够识别新版本

---

## 🐛 故障排除

### SVN 权限错误
```
如果出现权限错误：
1. 确认 WordPress.org 用户名和密码正确
2. 检查是否是插件维护者
3. 尝试在 svn.wordpress.org 上更新
```

### GitHub Actions 失败
```
检查事项：
1. Secrets 配置是否正确
2. 标签格式是否为 v*.*.* (如 v1.3.0)
3. 日志中的错误信息
4. 确认代码完全推送到 GitHub
```

### readme.txt 验证错误
```
常见问题：
1. 编码问题 - 确保使用 UTF-8 无 BOM
2. 换行符 - 使用 Unix 风格换行 (LF)
3. 格式 - 确保 section 前后有空行
4. 标签 - 避免使用 WordPress.org 不认可的标签
```

---

## 📊 发布检查清单

```
前置检查:
☐ 所有测试通过
☐ 代码审查完成
☐ 版本号更新
☐ readme.txt 更新
☐ Changelog 更新
☐ Git 标签创建

发布步骤:
☐ 选择发布方法 (自动/手动)
☐ 配置所需的 Secrets/权限
☐ 推送标签或手动上传
☐ 验证 WordPress.org 页面

发布后:
☐ 验证插件可安装
☐ 验证版本号显示正确
☐ 验证所有功能正常
☐ 在社区宣布发布
☐ 更新相关文档
```

---

## 📞 相关链接

- 🌐 插件页面: https://wordpress.org/plugins/sgoplus-file-share/
- 👤 开发者档案: https://profiles.wordpress.org/sgoleo/
- 📚 WordPress 插件开发指南: https://developer.wordpress.org/plugins/
- 🔐 Application Passwords: https://profiles.wordpress.org/sgoleo/
- 📖 SVN 指南: https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/

---

**发布日期**: 2026-06-09  
**版本**: v1.3.0  
**状态**: 准备就绪
