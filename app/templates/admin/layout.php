<?php
/**
 * 管理端全局布局：左侧固定导航 + 右侧内容区。
 * 依赖变量：$admin（当前管理员）、$flash（闪存消息）、$content（页面内容）、
 *          $pageTitle、$activeNav（导航高亮键）。
 */
$appName = function (): string {
    if (function_exists('env')) {
        $name = env('APP_NAME');
        if ($name !== null && $name !== '') {
            return (string) $name;
        }
    }
    return '签到系统';
};

$adminName = $admin['username'] ?? 'admin';
$flashMessage = $flash['message'] ?? '';
$flashType = $flash['type'] ?? 'success';

$navItems = [
    'dashboard' => ['label' => '仪表盘', 'url' => admin_url('/admin'), 'icon' => 'dashboard'],
    'activities' => ['label' => '活动管理', 'url' => admin_url('/admin/activities'), 'icon' => 'activity'],
    'users' => ['label' => '用户管理', 'url' => admin_url('/admin/users'), 'icon' => 'users'],
    'teams' => ['label' => '团队管理', 'url' => admin_url('/admin/teams'), 'icon' => 'teams'],
];
$currentNav = $activeNav ?? '';

$icons = [
    'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
    'activity' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'teams' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>',
];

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
    <title><?= htmlspecialchars($pageTitle ?? '管理后台') ?> · <?= htmlspecialchars($appName()) ?></title>
    <link rel="stylesheet" href="/static/css/admin.css<?= $cssVersion ?>">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="brand-text">
                <div class="brand-title"><?= htmlspecialchars($appName()) ?></div>
                <div class="brand-sub">管理后台</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($navItems as $key => $item): ?>
                <a href="<?= $item['url'] ?>" class="nav-link <?= $currentNav === $key ? 'active' : '' ?>">
                    <span class="nav-icon"><?= $icons[$item['icon']] ?? '' ?></span>
                    <span class="nav-label"><?= htmlspecialchars($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="admin-info">
                <div class="admin-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($adminName, 0, 1))) ?></div>
                <div class="admin-meta">
                    <div class="admin-name"><?= htmlspecialchars($adminName) ?></div>
                    <div class="admin-role">管理员</div>
                </div>
            </div>
            <div class="sidebar-actions">
                <a href="<?= admin_url('/admin/change-password') ?>" class="sidebar-action">修改密码</a>
                <a href="<?= admin_url('/admin/logout') ?>" class="sidebar-action danger">退出登录</a>
            </div>
        </div>
    </aside>

    <main class="admin-main">
        <div class="admin-content">
            <?php if ($flashMessage !== ''): ?>
                <div class="flash flash-<?= $flashType === 'error' ? 'error' : 'success' ?>">
                    <?= htmlspecialchars($flashMessage) ?>
                </div>
            <?php endif; ?>
            <?= $content ?>
        </div>
    </main>
</div>
</body>
</html>