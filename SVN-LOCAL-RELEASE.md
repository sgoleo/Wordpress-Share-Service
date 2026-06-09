# 本地 SVN 发布指南 - v1.3.0

## 📌 前提条件

### 安装 SVN 工具（选择一个）

#### 选项 1: TortoiseSVN（推荐用于 Windows）
1. 下载: https://tortoisesvn.net/downloads.html
2. 安装完成后，在 Windows 右键菜单会有 SVN 选项
3. 验证: 右键 → TortoiseSVN → About

#### 选项 2: SVN 命令行
1. 下载: https://subversion.apache.org/packages.html
2. 安装到系统 PATH
3. 验证: 打开 CMD，输入 `svn --version`

---

## 🚀 本地 SVN 发布步骤

### Step 1: 检出 WordPress.org SVN 仓库

#### 使用 TortoiseSVN（GUI）
```
1. 在你想要的位置（如 C:\wp-svn\）右键
2. 选择 "SVN Checkout..."
3. 输入 URL: https://plugins.svn.wordpress.org/sgoplus-file-share/
4. 点击 OK
5. 输入 WordPress.org 用户名和密码
6. 等待下载完成（可能需要几分钟）
```

#### 使用命令行
```bash
# 创建目录
md C:\wp-svn
cd C:\wp-svn

# 检出仓库
svn checkout https://plugins.svn.wordpress.org/sgoplus-file-share/
# 输入用户名: sgoleo
# 输入密码: (你的 WordPress.org 密码)
```

### Step 2: 准备发布文件

检出后的目录结构：
```
C:\wp-svn\sgoplus-file-share\
├── trunk\           (开发版本)
├── branches\        (分支)
├── tags\            (发布版本)
└── .svn\            (SVN 元数据)
```

#### 清理和更新 trunk

```bash
# 进入 trunk 目录
cd C:\wp-svn\sgoplus-file-share\trunk

# 删除所有文件（保留 .svn）
# 使用 TortoiseSVN: 在 trunk 中全选 → Delete（不选 .svn）
# 或使用命令行:
del /s /q *.*
for /d %x in (*) do @rd /s /q "%x"
```

#### 从 GitHub 复制最新文件

```bash
# 从 FREE 版本复制文件到 trunk
xcopy "C:\Users\dev\Programing\SGOplus-File-Share Free\*" C:\wp-svn\sgoplus-file-share\trunk\ /E /I /Y

# 删除不需要的文件（根据 .distignore）
cd C:\wp-svn\sgoplus-file-share\trunk

# 删除这些文件/文件夹:
del .git /s /q
del .github /s /q
del .distignore
del *.md (除了需要的文档)
del .editorconfig
del .gitignore

# 保留这些文件:
# - sgoplus-file-share.php
# - readme.txt
# - includes\
# - assets\
# - LICENSE (如果有)
```

### Step 3: 创建版本标签

#### 使用 TortoiseSVN（GUI）
```
1. 右键点击 trunk 文件夹
2. 选择 TortoiseSVN → Branch/Tag...
3. 选择 "Create a copy of the folder in the repository"
4. 指定: https://plugins.svn.wordpress.org/sgoplus-file-share/tags/1.3.0
5. 输入日志信息: "Release v1.3.0 - WordPress 7.0 Ready"
6. 点击 OK
```

#### 使用命令行
```bash
svn copy \
  https://plugins.svn.wordpress.org/sgoplus-file-share/trunk \
  https://plugins.svn.wordpress.org/sgoplus-file-share/tags/1.3.0 \
  -m "Release v1.3.0 - WordPress 7.0 Ready" \
  --username sgoleo
```

### Step 4: 提交更改到 SVN

#### 使用 TortoiseSVN（GUI）
```
1. 在 sgoplus-file-share\ 目录右键
2. 选择 "SVN Commit..."
3. 查看改动列表（应该包括更新的文件）
4. 输入日志信息: "Release v1.3.0 - WordPress 7.0 Ready"
5. 点击 OK
6. 输入 WordPress.org 密码
7. 等待提交完成
```

#### 使用命令行
```bash
cd C:\wp-svn\sgoplus-file-share

# 检查状态
svn status

# 添加新文件（如果有）
svn add trunk/*

# 提交更改
svn commit -m "Release v1.3.0 - WordPress 7.0 Ready" --username sgoleo
# 输入密码
```

### Step 5: 验证发布

访问 WordPress.org 插件页面：
```
https://wordpress.org/plugins/sgoplus-file-share/
```

检查清单：
- ✓ 版本显示为 1.3.0
- ✓ "Tested up to: 7.0" 显示
- ✓ 下载链接有效
- ✓ Changelog 显示正确

---

## 📋 SVN 发布检查清单

```
前置条件:
☐ 已安装 SVN (TortoiseSVN 或命令行)
☐ 有 WordPress.org 账户和权限
☐ 知道 WordPress.org 用户名和密码

准备工作:
☐ 从 GitHub 获取最新代码 (v1.3.0)
☐ 检出 WordPress.org SVN 仓库
☐ 备份现有 trunk（如果需要）

发布流程:
☐ 清理 trunk 目录
☐ 复制最新文件到 trunk
☐ 删除不需要的文件
☐ 创建 tags/1.3.0 标签
☐ 提交更改到 SVN

验证:
☐ WordPress.org 页面显示 v1.3.0
☐ 下载链接有效
☐ 所有文件完整
```

---

## 🔧 常见问题

### Q: 如何获取 WordPress.org 密码？
A: 使用你的 WordPress.org 用户名和密码。可以在 profiles.wordpress.org 生成 Application Password。

### Q: trunk 和 tags 的区别？
A: 
- **trunk**: 当前开发版本，用户更新时获取
- **tags**: 特定版本快照，不会改变

### Q: 如何编辑已发布的版本？
A: 编辑 trunk，然后创建新的 tags（如 1.3.1）。不能编辑已发布的 tags。

### Q: SVN 文件冲突怎么办？
A: 
1. 右键 → TortoiseSVN → Resolved（解决冲突）
2. 重新提交

### Q: 如何验证 SVN 提交成功？
A: 访问 https://wordpress.org/plugins/sgoplus-file-share/ 查看更新。通常需要 15-30 分钟显示。

---

## 🎯 快速参考

### TortoiseSVN 快捷键
- **Update**: 更新本地副本 (Ctrl+U)
- **Commit**: 提交更改 (Ctrl+K)
- **Check for modifications**: 查看更改 (Ctrl+F)

### 常用 SVN 命令
```bash
# 更新本地副本
svn update

# 检查状态
svn status

# 添加文件
svn add <file>

# 删除文件
svn delete <file>

# 提交
svn commit -m "message"

# 查看日志
svn log

# 复制（创建标签）
svn copy <source> <dest> -m "message"
```

---

## 📚 官方资源

- SVN 指南: https://developer.wordpress.org/plugins/wordpress-org/how-to-use-subversion/
- TortoiseSVN: https://tortoisesvn.net/
- WordPress 插件 SVN: https://plugins.svn.wordpress.org/

---

## ⚠️ 重要提示

1. **不要编辑已发布的 tags** - 创建新版本改为新的 tag
2. **定期更新本地副本** - 避免冲突
3. **清晰的提交信息** - 便于追踪更改
4. **备份重要文件** - 发布前保存备份

---

**现在可以开始本地 SVN 发布了！** 🚀
