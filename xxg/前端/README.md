# 微信步数修改小程序

一款功能完善的微信小程序，支持步数修改、积分系统、VIP会员、自动任务等功能。

## 📁 项目结构

```
├── 前端/                    # 微信小程序前端代码（发布用）
├── 后端/                    # PHP后端代码（发布用）
│   ├── admin/              # 管理后台
│   └── api/                # API接口
├── pages/                  # 开发用前端页面
├── admin/                  # 开发用后台
├── api/                    # 开发用API
└── README.md
```

## 🚀 部署步骤

### 1. 后端部署

1. 将 `后端` 文件夹内容上传到服务器网站根目录
2. 修改数据库配置：
   - `api/config.php`
   - `admin/config/database.php`
   
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'your_db_name');    // 数据库名
   define('DB_USER', 'your_db_user');    // 数据库用户
   define('DB_PASS', 'your_db_pass');    // 数据库密码
   ```

3. 访问 `https://your-domain.com/admin/setup.php` 进行安装
4. 或手动导入 `admin/sql/complete_install.sql`

### 2. 前端部署

1. 使用微信开发者工具打开 `前端` 文件夹
2. 修改 `app.js` 中的API地址：
   ```javascript
   apiBase: 'https://your-domain.com/api/',
   ```
3. 修改 `pages/login/login.js` 中的API地址：
   ```javascript
   const API_BASE = 'https://your-domain.com/api/';
   ```
4. 上传并提交审核

### 3. 后台配置

访问 `https://your-domain.com/admin/` 登录后台

默认账号：`admin`  
默认密码：`admin123`

必须配置：
- 微信小程序 AppID 和 AppSecret（系统配置）
- 步数修改API密钥：`2e1ea3f60e06d0c5`（系统配置）

## ✨ 功能特性

### 前端功能
- 📱 微信一键登录
- 🏃 步数修改（支持多平台）
- 💰 积分系统（签到、广告、邀请、分享）
- 👑 VIP会员（免费修改、自动任务）
- 🎫 卡密兑换
- 👥 邀请好友（记录邀请关系）
- ⏰ VIP自动任务

### 后台功能
- 📊 数据概览
- 👥 用户管理
- 💰 积分记录
- 🎫 卡密管理（批量生成、导出）
- ⏰ 定时任务管理
- 🖼️ 轮播图管理
- 🎯 运营配置
- ⚙️ 系统配置
- 🔐 账号设置（修改用户名/密码）
- 📝 操作日志

## 🔧 定时任务配置

VIP自动任务需要配置服务器定时任务：

```bash
# 每分钟执行一次
* * * * * php /www/wwwroot/your-domain.com/api/cron_execute_tasks.php
```

## 📝 注意事项

1. 服务器需要支持 PHP 7.0+ 和 MySQL 5.6+
2. 需要开启 PHP 的 curl 扩展
3. `uploads` 目录需要写入权限
4. 建议使用 HTTPS
5. 微信小程序需要配置服务器域名白名单
6. **重要**：`api/config.php` 必须包含完整的函数定义（getPostData、generateInviteCode、checkUserStatus）

## 🎨 主题配色

- 主色调：#667eea（紫色渐变）
- VIP配色：#D4A574（土豪金）

## 📄 License

MIT License
