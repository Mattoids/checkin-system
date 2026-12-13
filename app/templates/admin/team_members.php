<?php
/**
 * 团队成员管理页。
 * 依赖变量：$team、$members、$search。
 */
$team = is_array($team ?? null) ? $team : [];
$members = $members ?? [];
$search = trim((string) ($search ?? ''));
$tid = (int) ($team['id'] ?? 0);

$roleLabels = ['owner' => '创建者', 'admin' => '管理员', 'member' => '成员'];
$roleOptions = ['owner' => '创建者', 'admin' => '管理员', 'member' => '成员'];
?>

<div class="page-header">
    <div>
        <h1 class="page-title">团队成员</h1>
        <p class="page-sub"><?= htmlspecialchars((string) ($team['name'] ?? '')) ?> · 共 <?= count($members) ?> 名成员<?= $search !== '' ? '（筛选自全部成员）' : '' ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('/admin/teams') ?>">返回团队列表</a>
</div>

<div class="filter-bar">
    <form class="filter-form" method="get" action="<?= admin_url('/admin/teams/' . $tid . '/members') ?>">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索成员用户名 / 昵称 / 团队内昵称" class="filter-input" autocomplete="off">
        <button type="submit" class="btn btn-primary btn-sm">筛选</button>
        <?php if ($search !== ''): ?>
            <a href="<?= admin_url('/admin/teams/' . $tid . '/members') ?>" class="btn btn-ghost btn-sm">重置</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title">成员列表</div>
        <div class="card-sub">邀请码：<?= htmlspecialchars((string) ($team['team_code'] ?? '')) ?></div>
    </div>

    <?php if (empty($members)): ?>
        <div class="empty-state">
            <p><?= $search !== '' ? '没有匹配的成员' : '该团队暂无成员' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th class="left">成员</th>
                    <th>团队内昵称</th>
                    <th>角色</th>
                    <th>加入时间</th>
                    <th class="right">操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <?php
                    $uid = (int) ($m['user_id'] ?? 0);
                    $currentRole = (string) ($m['role'] ?? 'member');
                    $nickname = trim((string) ($m['nickname'] ?? ''));
                    $username = trim((string) ($m['username'] ?? ''));
                    $showName = $nickname !== '' ? $nickname : ($username !== '' ? $username : ('#' . $uid));
                    $teamNick = trim((string) ($m['team_nickname'] ?? ''));
                    ?>
                    <tr>
                        <td class="left">
                            <div class="user-cell">
                                <span class="avatar-sm"><?= htmlspecialchars(mb_strtoupper(mb_substr($showName, 0, 1))) ?></span>
                                <div>
                                    <div class="cell-title"><?= htmlspecialchars($showName) ?></div>
                                    <?php if ($username !== ''): ?>
                                        <div class="cell-sub">@<?= htmlspecialchars($username) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= $teamNick !== '' ? htmlspecialchars($teamNick) : '<span class="text-muted">—</span>' ?></td>
                        <td>
                            <span class="badge badge-<?= $currentRole === 'owner' ? 'purple' : ($currentRole === 'admin' ? 'blue' : 'gray') ?>">
                                <?= htmlspecialchars($roleLabels[$currentRole] ?? $currentRole) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars(date('Y-m-d', strtotime((string) ($m['joined_at'] ?? 'now')))) ?></td>
                        <td class="right">
                            <div class="row-actions">
                                <form method="post" action="<?= admin_url('/admin/teams/' . $tid . '/members/role') ?>" class="inline-form role-form">
                                    <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
                                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                                    <select name="role" class="filter-select filter-select-sm">
                                        <?php foreach ($roleOptions as $value => $label): ?>
                                            <option value="<?= htmlspecialchars($value) ?>" <?= $currentRole === $value ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-ghost btn-sm">设置角色</button>
                                </form>
                                <form method="post" action="<?= admin_url('/admin/teams/' . $tid . '/members/remove') ?>" class="inline-form" onsubmit="return confirm('确定要将该成员移出团队吗？');">
                                    <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
                                    <input type="hidden" name="user_id" value="<?= $uid ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">移除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>