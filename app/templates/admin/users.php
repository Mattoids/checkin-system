<?php
/**
 * 用户管理列表页。
 * 依赖变量：$users、$search、$pg。
 */
$users = $users ?? [];
$search = $search ?? '';
$pg = $pg ?? ['page' => 1, 'totalPages' => 1, 'hasPrev' => false, 'hasNext' => false, 'prevUrl' => '', 'nextUrl' => '', 'total' => 0];

$displayName = static function (array $u): string {
    $name = trim((string) ($u['nickname'] ?? ''));
    if ($name === '') {
        $name = trim((string) ($u['username'] ?? ''));
    }
    return $name !== '' ? $name : ('#' . (int) $u['id']);
};
?>
<div class="page-header">
    <div>
        <h1 class="page-title">用户管理</h1>
        <p class="page-sub">共 <?= (int) $pg['total'] ?> 个用户</p>
    </div>
    <a class="btn btn-primary" href="<?= admin_url('/admin/users/merge') ?>">合并用户</a>
</div>

<div class="filter-bar">
    <form class="filter-form" method="get" action="<?= admin_url('/admin/users') ?>">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索用户名/昵称" class="filter-input">
        <button type="submit" class="btn btn-primary btn-sm">筛选</button>
        <a href="<?= admin_url('/admin/users') ?>" class="btn btn-ghost btn-sm">重置</a>
    </form>
</div>

<div class="card">
    <?php if (empty($users)): ?>
        <div class="empty-state">
            <p><?= $search !== '' ? '没有匹配的用户' : '暂无用户' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th class="left">用户</th>
                    <th>所属团队</th>
                    <th>活动参与</th>
                    <th>注册时间</th>
                    <th class="right">操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $uid = (int) $u['id']; ?>
                    <tr>
                        <td class="left">
                            <div class="user-cell">
                                <span class="avatar-sm"><?= htmlspecialchars(mb_strtoupper(mb_substr($displayName($u), 0, 1))) ?></span>
                                <div>
                                    <div class="cell-title"><?= htmlspecialchars($displayName($u)) ?></div>
                                    <?php if (($u['username'] ?? '') !== ''): ?>
                                        <div class="cell-sub">@<?= htmlspecialchars($u['username']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td><?= (int) $u['team_count'] ?> 个</td>
                        <td><?= (int) $u['checkin_count'] ?> 次</td>
                        <td><?= htmlspecialchars(date('Y-m-d', strtotime((string) $u['created_at']))) ?></td>
                        <td class="right">
                            <div class="row-actions">
                                <a class="btn btn-ghost btn-sm" href="<?= admin_url('/admin/users/' . $uid) ?>">详情</a>
                                <form method="post" action="<?= admin_url('/admin/users/' . $uid . '/clear-password') ?>" class="inline-form" onsubmit="return confirm('确定要清空 <?= htmlspecialchars($displayName($u)) ?> 的登录密码吗？');">
                                    <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm">清空密码</button>
                                </form>
                                <form method="post" action="<?= admin_url('/admin/users/' . $uid . '/delete') ?>" class="inline-form" onsubmit="return confirm('确定要删除该用户吗？删除后无法恢复。');">
                                    <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (($pg['totalPages'] ?? 1) > 1): ?>
            <div class="pagination">
                <?php if ($pg['hasPrev']): ?>
                    <a class="page-link" href="<?= htmlspecialchars($pg['prevUrl']) ?>">&laquo; 上一页</a>
                <?php endif; ?>
                <span class="page-info">第 <?= (int) $pg['page'] ?> / <?= (int) $pg['totalPages'] ?> 页</span>
                <?php if ($pg['hasNext']): ?>
                    <a class="page-link" href="<?= htmlspecialchars($pg['nextUrl']) ?>">下一页 &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>