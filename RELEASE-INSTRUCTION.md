# v1.3.0 WordPress.org 发布指令

## 🔍 仓库确认

### 正确的仓库映射
```
📦 FREE 版本
├─ 主要公开仓库: https://github.com/sgoleo/Wordpress-Share-Service.git
├─ 备用仓库: https://github.com/sgoleo/SGOplus-WP-Share.git
└─ WordPress.org 发布目标: Wordpress-Share-Service

📦 PRO 版本
└─ 私密仓库: https://github.com/sgoleo/SGOplus-File-Share.git
```

---

## 🚀 v1.3.0 发布步骤

### Step 1: 确保主仓库是最新的

```bash
# 进入 FREE 版本目录
cd "C:\Users\dev\Programing\SGOplus-File-Share Free"

# 查看当前远程
git remote -v

# 确保 upstream 是主发布仓库
git remote -v | grep upstream
# 应该显示: https://github.com/sgoleo/Wordpress-Share-Service.git
```

### Step 2: 推送到上游仓库

```bash
# 方法 A: 如果主分支是 main
git push upstream main
git push upstream v1.3.0

# 或者方法 B: 如果使用 feature 分支
git push upstream feature/wordpress-7.0-compat
git push upstream v1.3.0
```

### Step 3: 验证 GitHub

访问正确的仓库：
```
https://github.com/sgoleo/Wordpress-Share-Service
```

验证：
- ✓ 代码已推送
- ✓ v1.3.0 标签存在
- ✓ GitHub Actions 工作流已触发

### Step 4: 配置 WordPress.org Secrets

在正确的仓库中设置 GitHub Secrets：
```
https://github.com/sgoleo/Wordpress-Share-Service/settings/secrets/actions
```

添加：
- `WORDPRESS_ORG_USERNAME`: sgoleo
- `WORDPRESS_ORG_PASSWORD`: (Application Password)

### Step 5: 监控自动发布

访问：
```
https://github.com/sgoleo/Wordpress-Share-Service/actions
```

查看 "WordPress.org Release" 工作流运行

### Step 6: 验证发布完成

访问 WordPress.org 插件页面：
```
https://wordpress.org/plugins/sgoplus-file-share/
```

验证：
- ✓ 版本显示 1.3.0
- ✓ 可以下载和安装
- ✓ Changelog 显示正确

---

## 📝 仓库说明

### FREE 版本仓库
- **主仓库**: `Wordpress-Share-Service` (用于 WordPress.org 发布)
- **备用仓库**: `SGOplus-WP-Share` (可能是公开分叉或镜像)
- **用途**: 发布到 WordPress.org 插件目录
- **可见性**: 公开
- **发布目标**: WordPress.org

### PRO 版本仓库
- **仓库**: `SGOplus-File-Share`
- **可见性**: 私密
- **用途**: 私密 PRO 开发
- **发布目标**: 私密用户发布

---

## ⚠️ 重要注意

### 不要
```
❌ 从 SGOplus-WP-Share 推送到 WordPress.org
❌ 混淆 FREE 和 PRO 仓库
❌ 在错误的仓库中发布
```

### 要
```
✅ 从 Wordpress-Share-Service 推送到 WordPress.org
✅ 确认是正确的仓库后再推送
✅ 分别管理 FREE 和 PRO 仓库
```

---

## 🔄 多仓库管理

### 本地同步多个 upstream

```bash
# 当前 FREE 版本目录配置
git remote -v

# 如果需要同时管理两个上游
# origin: SGOplus-WP-Share (origin)
# upstream: Wordpress-Share-Service (upstream)

# 推送时指定目标
git push upstream main           # 推送到 Wordpress-Share-Service
git push origin main             # 推送到 SGOplus-WP-Share
```

---

## 📋 发布检查清单

```
前置检查:
☐ 确认在正确的仓库: Wordpress-Share-Service
☐ 版本号: 1.3.0
☐ Git 标签: v1.3.0 已创建
☐ WordPress.org Secrets 已配置

发布步骤:
☐ git push upstream main
☐ git push upstream v1.3.0
☐ GitHub Actions 工作流开始运行
☐ 等待工作流完成 (3-5 分钟)

验证:
☐ WordPress.org 页面显示 v1.3.0
☐ 可以搜索和安装插件
☐ Changelog 显示正确
☐ 更新通知正常工作
```

---

## 🚀 现在执行发布

```bash
cd "C:\Users\dev\Programing\SGOplus-File-Share Free"

# 推送到 Wordpress-Share-Service（upstream）
git push upstream feature/wordpress-7.0-compat
git push upstream v1.3.0

# 或者如果主分支是 main
git push upstream main
git push upstream v1.3.0
```

然后监控：
```
https://github.com/sgoleo/Wordpress-Share-Service/actions
```

---

**确认无误后执行发布！** ✅
