<?php
/**
 * 团队管理列表页。
 * 依赖变量：$teams、$search、$pg。
 */
$teams = $teams ?? [];
$search = $search ?? '';
$pg = $pg ?? ['page' => 1, 'totalPages' => 1, 'hasPrev' => false, 'hasNext' => false, 'prevUrl' => '', 'nextUrl' => '', 'total' => 0];
?>
<div class="page-header">
    <div>
        <h1 class="page-title">团队管理</h1>
        <p class="page-sub">共 <?= (int) $pg['total'] ?> 个团队</p>
    </div>
    <a class="btn btn-primary" href="<?= admin_url('/admin/teams/create') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        创建团队
    </a>
</div>

<div class="filter-bar">
    <form class="filter-form" method="get" action="<?= admin_url('/admin/teams') ?>">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索团队名称" class="filter-input">
        <button type="submit" class="btn btn-primary btn-sm">筛选</button>
        <a href="<?= admin_url('/admin/teams') ?>" class="btn btn-ghost btn-sm">重置</a>
    </form>
</div>

<div class="card">
    <?php if (empty($teams)): ?>
        <div class="empty-state">
            <p><?= $search !== '' ? '没有匹配的团队' : '暂无团队' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th class="left">团队</th>
                    <th>成员</th>
                    <th>活动</th>
                    <th>创建时间</th>
                    <th class="right">操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($teams as $t): ?>
                    <?php $tid = (int) $t['id']; ?>
                    <tr>
                        <td class="left">
                            <div class="cell-title"><?= htmlspecialchars($t['name']) ?></div>
                            <div class="cell-sub">ID: <?= $tid ?> · 邀请码: <?= htmlspecialchars($t['team_code'] ?? '') ?></div>
                        </td>
                        <td><?= (int) $t['member_count'] ?> 人</td>
                        <td><?= (int) $t['activity_count'] ?> 个</td>
                        <td><?= htmlspecialchars(date('Y-m-d', strtotime((string) $t['created_at']))) ?></td>
                        <td class="right">
                            <div class="row-actions">
                                <a class="btn btn-ghost btn-sm" href="<?= admin_url('/admin/teams/' . $tid . '/dashboard') ?>">看板</a>
                                <a class="btn btn-ghost btn-sm" href="<?= admin_url('/admin/teams/' . $tid . '/members') ?>">成员</a>
                                <a class="btn btn-ghost btn-sm" href="<?= admin_url('/admin/teams/' . $tid . '/edit') ?>">编辑</a>
                                <form method="post" action="<?= admin_url('/admin/teams/' . $tid . '/delete') ?>" class="inline-form" onsubmit="return confirm('确定要删除该团队吗？删除后无法恢复。');">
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