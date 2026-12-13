# 签到系统

一个轻量级的移动端签到系统，支持个人活动、团队活动、每日/单次签到、微信授权登录和匿名登录。

## 主要功能

- **活动签到**：创建签到活动，支持“仅一次”或“每日签到”模式。
- **团队管理**：创建团队、邀请成员、设置团队内显示名和备注。
- **默认活动**：可为团队设置默认活动，首页自动进入。
- **活动管理**：团队创建者可管理本团队所有活动。
- **签到统计**：查看活动总签到人数及个人签到次数。
- **多种登录**：支持微信 OAuth 登录和匿名用户名登录。
- **长期登录态**：微信授权采用静默方式（snsapi_base，用户无感知）；配合「记住我」令牌，登录态默认保留 1 年，会话失效后自动恢复，无需重复登录。

## 环境要求

- PHP >= 8.0（建议 8.1 / 8.2 / 8.3）
- MySQL 5.7+ 或 MariaDB 10.2+（InnoDB + utf8mb4）
- 必需 PHP 扩展：`pdo`、`pdo_mysql`、`mbstring`、`curl`
- 可选 PHP 扩展：`redis`（未安装时自动关闭缓存）

## 快速部署

1. 克隆代码到服务器。
2. 导入数据库：`database.sql`。（已有旧库需先执行 `migrations/001_add_remember_token.sql` 增加令牌字段）
3. 复制根目录的 `.env.example` 为 `.env` 并修改配置：
   ```bash
   cp .env.example .env
   vim .env
   ```
   修改数据库账号密码、`APP_SECRET`、微信 `WECHAT_APP_ID` / `WECHAT_APP_SECRET`。
4. 配置 Web 服务器，DocumentRoot 指向 `public/` 目录。

### Nginx 参考配置

```nginx
server {
    listen 80;
    server_name checkin.example.com;
    root /path/to/checkin-system/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### Apache 参考配置

已自带 `public/.htaccess`，开启 `mod_rewrite` 并将 DocumentRoot 指向 `public/` 即可。

## 目录说明

```
app/
  Controller/    控制器
  Core/          路由、请求、响应、视图、数据库、Session、缓存
  Model/         数据模型
  Service/       业务逻辑
  templates/     视图模板
.env             配置文件（从 .env.example 复制）
public/          Web 入口（静态资源 + index.php）
database.sql     数据库结构
```

## 浏览器兼容性

本项目针对移动端浏览器（微信内置浏览器、iOS Safari、Android Chrome）优化，桌面端浏览器同样兼容。

- 日期/时间选择器使用 HTML5 原生控件；桌面端通过 `HTMLInputElement.showPicker()` 触发，需要 Chrome 99+ / Edge 99+ / Safari 16+，旧版浏览器会自动回退到原生点击行为。
- 推荐使用各平台最新版 Chromium 内核浏览器或 Safari 访问。

## 安全提示

- 生产环境务必将 `.env` 中的 `APP_SECRET` 修改为随机长字符串。
- 登录态时长由 `.env` 的 `SESSION_LIFETIME` 控制（单位秒，默认 31536000 = 1 年）；cookie 的 `secure` 标志会在 HTTPS（含反向代理 `X-Forwarded-Proto: https`）下自动开启。
- 长期登录意味着设备丢失后他人可在有效期内直接使用，建议在「我的」里避免设置过于简单的用户名密码；需要收紧时可把 `SESSION_LIFETIME` 调小。
- 不要将 `.env` 提交到版本库。
