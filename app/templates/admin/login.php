<?php
/**
 * 管理端登录页（独立页面，不使用后台布局）。
 * 依赖变量：$error（错误提示）、$username（回显用户名）、$flash（闪存消息）。
 */
$errorMessage = $error ?? '';
$flashMessage = $flash['message'] ?? '';
$flashType = $flash['type'] ?? 'success';

$cssVersion = '';
$cssPath = __DIR__ . '/../../../public/static/css/admin.css';
if (file_exists($cssPath)) {
    $cssVersion = '?' . filemtime($cssPath);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>登录 · 签到系统管理后台</title>
    <link rel="stylesheet" href="/static/css/admin.css<?= $cssVersion ?>">
</head>
<body class="login-page">
<div class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <div class="brand-logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="brand-title">签到系统</div>
            <div class="brand-sub">管理后台</div>
        </div>

        <?php if ($flashMessage !== ''): ?>
            <div class="flash flash-<?= $flashType === 'error' ? 'error' : 'success' ?>">
                <?= htmlspecialchars($flashMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="flash flash-error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <form class="login-form" method="post" action="<?= admin_url('/admin/login') ?>" autocomplete="off">
            <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($username ?? '') ?>" placeholder="请输入用户名" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" placeholder="请输入密码" required>
            </div>
            <button type="submit" class="btn btn-block">登录</button>
        </form>

        <div class="login-footer">该方法仅授权管理员使用</div>
    </div>
</div>
</body>
</html>