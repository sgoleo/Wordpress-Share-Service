# 快速 SVN 发布 - v1.3.0（4个步骤）

## 📋 所需软件

- **TortoiseSVN** 或 **SVN 命令行工具**
- WordPress.org 账户 (用户名: sgoleo)
- v1.3.0 源代码（已在本地）

---

## 🚀 发布步骤

### Step 1: 检出 WordPress.org SVN 仓库

**使用 TortoiseSVN（推荐）:**
1. 右键在 `C:\wp-svn\` 目录
2. 选择 "SVN Checkout..."
3. 输入 URL:
   ```
   https://plugins.svn.wordpress.org/sgoplus-file-share/
   ```
4. 输入 WordPress.org 用户名和密码
5. 等待完成

**或使用命令行:**
```bash
cd C:\wp-svn
svn checkout https://plugins.svn.wordpress.org/sgoplus-file-share/
```

---

### Step 2: 更新 trunk（开发版本）

**清理现有文件:**
```bash
cd C:\wp-svn\sgoplus-file-share\trunk

# Windows 命令行
del /s /q *.*
for /d %x in (*) do @rd /s /q "%x"
```

**复制最新文件:**
```bash
xcopy "C:\Users\dev\Programing\SGOplus-File-Share Free\*" . /E /I /Y

# 删除不需要的文件
del .git /s /q
del .github /s /q
del .distignore
del *.md
del .editorconfig
```

**或使用 TortoiseSVN:**
1. 打开 trunk 文件夹
2. 全选现有文件（不选 .svn）
3. 删除
4. 从 `C:\Users\dev\Programing\SGOplus-File-Share Free\` 复制文件到 trunk
5. 删除不需要的文件（.git, *.md 等）

---

### Step 3: 创建版本标签 (tags/1.3.0)

**使用 TortoiseSVN:**
1. 右键 trunk 文件夹
2. TortoiseSVN → Branch/Tag...
3. 选择 "Create a copy of the folder"
4. 输入目标:
   ```
   https://plugins.svn.wordpress.org/sgoplus-file-share/tags/1.3.0
   ```
5. 日志信息: `Release v1.3.0 - WordPress 7.0 Ready`
6. 点击 OK

**或使用命令行:**
```bash
svn copy \
  https://plugins.svn.wordpress.org/sgoplus-file-share/trunk \
  https://plugins.svn.wordpress.org/sgoplus-file-share/tags/1.3.0 \
  -m "Release v1.3.0 - WordPress 7.0 Ready" \
  --username sgoleo
```

---

### Step 4: 提交更改

**使用 TortoiseSVN:**
1. 右键 sgoplus-file-share 目录
2. SVN Commit...
3. 日志信息: `Release v1.3.0 - WordPress 7.0 Ready`
4. 确认并输入密码
5. 等待完成

**或使用命令行:**
```bash
cd C:\wp-svn\sgoplus-file-share

# 检查状态
svn status

# 如果有新文件，添加它们
svn add trunk/*

# 提交
svn commit -m "Release v1.3.0 - WordPress 7.0 Ready" --username sgoleo
# 输入 WordPress.org 密码
```

---

## ✅ 验证发布

发布完成后（通常需要 15-30 分钟），访问：
```
https://wordpress.org/plugins/sgoplus-file-share/
```

检查：
- ✓ 版本显示为 1.3.0
- ✓ "Tested up to: 7.0"
- ✓ 可以下载和安装
- ✓ Changelog 显示正确

---

## 📞 需要帮助？

详见完整指南: `SVN-LOCAL-RELEASE.md`

---

**版本: v1.3.0**
**发布日期: 2026-06-09**
**目标: WordPress.org 插件目录**
