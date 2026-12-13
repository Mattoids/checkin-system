<?php
/**
 * 用户详情页。
 * 依赖变量：$user、$teams、$checkins。
 */
$user = is_array($user ?? null) ? $user : [];
$teams = $teams ?? [];
$checkins = $checkins ?? [];

$displayName = trim((string) ($user['nickname'] ?? ''));
if ($displayName === '') {
    $displayName = trim((string) ($user['username'] ?? ''));
}
if ($displayName === '') {
    $displayName = '#' . (int) ($user['id'] ?? 0);
}
$avatar = trim((string) ($user['avatar'] ?? ''));
$hasPassword = !empty($user['password_hash'] ?? '');
$createTime = isset($user['created_at']) ? date('Y-m-d H:i', strtotime((string) $user['created_at'])) : '—';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">用户详情</h1>
        <p class="page-sub">#[<?= (int) ($user['id'] ?? 0) ?>] <?= htmlspecialchars($displayName) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('/admin/users') ?>">返回列表</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card-head">
            <div class="card-title">用户信息</div>
        </div>
        <div class="detail-list">
            <div class="detail-item">
                <span class="detail-label">用户名</span>
                <span class="detail-value"><?= htmlspecialchars($user['username'] ?? '—') ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">昵称</span>
                <span class="detail-value"><?= htmlspecialchars($user['nickname'] ?? '—') ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">登录密码</span>
                <span class="detail-value"><?= $hasPassword ? '<span class="badge badge-green">已设置</span>' : '<span class="badge badge-gray">未设置</span>' ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">创建时间</span>
                <span class="detail-value"><?= htmlspecialchars($createTime) ?></span>
            </div>
        </div>
        <div style="padding: 12px 20px 20px; border-top: 1px solid var(--border);">
            <form method="post" action="<?= admin_url('/admin/users/' . (int) ($user['id'] ?? 0) . '/clear-password') ?>" onsubmit="return confirm('确定要清空该用户的登录密码吗？清空后该用户仅用用户名即可登录。');">
                <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
                <button type="submit" class="btn btn-ghost btn-sm">清空密码</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">所属团队（<?= count($teams) ?>）</div>
        </div>
        <?php if (empty($teams)): ?>
            <div class="empty-state">
                <p>该用户暂无团队</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th class="left">团队</th>
                        <th>角色</th>
                        <th class="right">加入时间</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($teams as $t): ?>
                        <tr>
                            <td class="left"><?= htmlspecialchars($t['name']) ?></td>
                            <td>
                                <?php
                                $roleLabels = ['owner' => '创建者', 'admin' => '管理员', 'member' => '成员'];
                                $role = $t['role'] ?? 'member';
                                ?>
                                <span class="badge"><?= htmlspecialchars($roleLabels[$role] ?? $role) ?></span>
                            </td>
                            <td class="right"><?= htmlspecialchars(date('Y-m-d', strtotime((string) $t['joined_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head">
            <div class="card-title">最近签到（<?= count($checkins) ?>）</div>
        </div>
        <?php if (empty($checkins)): ?>
            <div class="empty-state">
                <p>该用户暂无签到记录</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th class="left">活动</th>
                        <th>签到日期</th>
                        <th class="right">签到时间</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($checkins as $c): ?>
                        <tr>
                            <td class="left"><?= htmlspecialchars($c['activity_title'] ?? '—') ?></td>
                            <td><?= htmlspecialchars($c['checkin_date'] ?? '') ?></td>
                            <td class="right"><?= htmlspecialchars(date('H:i', strtotime((string) $c['checkin_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>