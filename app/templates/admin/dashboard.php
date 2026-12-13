<?php
/**
 * 仪表盘页。依赖变量：$stats（总量统计）、$recentCheckins（最近签到）。
 */
$stats = $stats ?? [];
$recentCheckins = $recentCheckins ?? [];

$cards = [
    ['key' => 'users', 'label' => '用户总数', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>', 'url' => admin_url('/admin/users')],
    ['key' => 'teams', 'label' => '团队总数', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>', 'url' => admin_url('/admin/teams')],
    ['key' => 'activities', 'label' => '活动总数', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>', 'url' => admin_url('/admin/activities')],
    ['key' => 'checkins', 'label' => '签到次数', 'icon' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>', 'url' => admin_url('/admin/activities')],
];
?>
<div class="page-header">
    <div>
        <h1 class="page-title">仪表盘</h1>
        <p class="page-sub">系统数据概览</p>
    </div>
</div>

<div class="stats-grid">
    <?php foreach ($cards as $card): ?>
        <a class="stat-card" href="<?= $card['url'] ?>">
            <div class="stat-icon"><?= $card['icon'] ?></div>
            <div class="stat-body">
                <div class="stat-value"><?= number_format((int) ($stats[$card['key']] ?? 0)) ?></div>
                <div class="stat-label"><?= $card['label'] ?></div>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title">最近签到</div>
        <a class="card-link" href="<?= admin_url('/admin/activities') ?>">管理活动</a>
    </div>
    <?php if (empty($recentCheckins)): ?>
        <div class="empty-state">
            <p>暂无签到记录</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>签到用户</th>
                    <th>活动</th>
                    <th>签到日期</th>
                    <th class="right">签到时间</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentCheckins as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['user_name'] ?? '') ?></td>
                        <td class="left"><?= htmlspecialchars($c['activity_title'] ?? '') ?></td>
                        <td><?= htmlspecialchars($c['checkin_date'] ?? '') ?></td>
                        <td class="right"><?= htmlspecialchars(date('H:i', strtotime($c['checkin_at'] ?? 'now'))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>