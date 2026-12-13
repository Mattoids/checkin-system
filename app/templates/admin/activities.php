<?php
/**
 * 活动管理列表页。
 * 依赖变量：$activities、$teams、$search、$teamId、$pg。
 */
$activities = $activities ?? [];
$teams = $teams ?? [];
$search = $search ?? '';
$teamId = (int) ($teamId ?? 0);
$pg = $pg ?? ['page' => 1, 'totalPages' => 1, 'hasPrev' => false, 'hasNext' => false, 'prevUrl' => '', 'nextUrl' => '', 'total' => 0];

$statusOf = static function (array $a): array {
    $now = date('Y-m-d H:i:s');
    $start = !empty($a['start_time']) ? date('Y-m-d H:i:s', strtotime($a['start_time'])) : null;
    $end = !empty($a['end_time']) ? date('Y-m-d H:i:s', strtotime($a['end_time'])) : null;
    if ($start === null && $end === null) {
        return ['label' => '长期有效', 'type' => 'gray'];
    }
    if ($start !== null && $end !== null) {
        if ($now < $start) return ['label' => '未开始', 'type' => 'gray'];
        if ($now > $end) return ['label' => '已结束', 'type' => 'gray'];
        return ['label' => '进行中', 'type' => 'green'];
    }
    if ($start !== null) {
        return $now < $start ? ['label' => '未开始', 'type' => 'gray'] : ['label' => '进行中', 'type' => 'green'];
    }
    return $now > $end ? ['label' => '已结束', 'type' => 'gray'] : ['label' => '进行中', 'type' => 'green'];
};
?>
<div class="page-header">
    <div>
        <h1 class="page-title">活动管理</h1>
        <p class="page-sub">共 <?= (int) $pg['total'] ?> 个活动</p>
    </div>
    <a class="btn btn-primary" href="<?= admin_url('/admin/activities/create') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        创建活动
    </a>
</div>

<div class="filter-bar">
    <form class="filter-form" method="get" action="<?= admin_url('/admin/activities') ?>">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索活动标题" class="filter-input">
        <select name="team_id" class="filter-select">
            <option value="0" <?= $teamId === 0 ? 'selected' : '' ?>>全部团队</option>
            <?php foreach ($teams as $t): ?>
                <option value="<?= (int) $t['id'] ?>" <?= $teamId === (int) $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">筛选</button>
        <a href="<?= admin_url('/admin/activities') ?>" class="btn btn-ghost btn-sm">重置</a>
    </form>
</div>

<div class="card">
    <?php if (empty($activities)): ?>
        <div class="empty-state">
            <p><?= $search !== '' || $teamId > 0 ? '没有匹配的活动' : '暂无活动' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th class="left">活动</th>
                    <th>团队</th>
                    <th>模式</th>
                    <th>开始时间</th>
                    <th>结束时间</th>
                    <th>签到次数</th>
                    <th>状态</th>
                    <th class="right">操作</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($activities as $a): ?>
                    <?php $st = $statusOf($a); ?>
                    <tr>
                        <td class="left">
                            <div class="cell-title"><?= htmlspecialchars($a['title']) ?></div>
                            <?php if (!empty($a['description'])): ?>
                                <div class="cell-sub"><?= htmlspecialchars(mb_strimwidth($a['description'], 0, 40, '…')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= $a['team_name'] ? htmlspecialchars($a['team_name']) : '全网' ?></td>
                        <td><?= $a['checkin_mode'] === 'daily' ? '每日' : '单次' ?></td>
                        <td><?= $a['start_time'] ? htmlspecialchars(date('Y-m-d H:i', strtotime($a['start_time']))) : '—' ?></td>
                        <td><?= $a['end_time'] ? htmlspecialchars(date('Y-m-d H:i', strtotime($a['end_time']))) : '—' ?></td>
                        <td><?= (int) $a['checkin_count'] ?></td>
                        <td><span class="badge badge-<?= $st['type'] ?>"><?= $st['label'] ?></span></td>
                        <td class="right">
                            <div class="row-actions">
                                <a class="btn btn-ghost btn-sm" href="<?= admin_url('/admin/activities/' . htmlspecialchars($a['act_id']) . '/edit') ?>">编辑</a>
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