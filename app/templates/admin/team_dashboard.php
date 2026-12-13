<?php
/**
 * 管理端团队签到看板。
 * 依赖变量：$team、$members、$activities、$counts、$memberTotal、$activityTotal、
 *           $totalCheckins、$startDate、$endDate、$view（board|excel）。
 */
$team = $team ?? [];
$members = $members ?? [];
$activities = $activities ?? [];
$counts = $counts ?? [];
$memberTotal = $memberTotal ?? [];
$activityTotal = $activityTotal ?? [];
$totalCheckins = (int) ($totalCheckins ?? 0);
$startDate = $startDate ?? '';
$endDate = $endDate ?? '';
$activityName = $activityName ?? '';
$view = $view ?? 'board';

$weekdays = ['日', '一', '二', '三', '四', '五', '六'];
$startWeekday = $startDate !== '' ? '周' . $weekdays[(int) date('w', strtotime($startDate))] : '';
$endWeekday = $endDate !== '' ? '周' . $weekdays[(int) date('w', strtotime($endDate))] : '';
// 日期范围展示：按名称搜索时可能跨全部时间
$rangeText = ($startDate !== '' && $endDate !== '')
    ? $startDate . '（' . $startWeekday . '） ~ ' . $endDate . '（' . $endWeekday . '）'
    : '全部时间';

$tid = (int) ($team['id'] ?? 0);
// 导出链接携带当前筛选条件，保证导出内容与页面展示一致
$exportQuery = http_build_query([
    'start_date' => $startDate,
    'end_date' => $endDate,
    'activity_name' => $activityName,
]);
$viewUrl = static function (string $v) use ($tid, $startDate, $endDate, $activityName): string {
    return admin_url('/admin/teams/' . $tid . '/dashboard') . '?' . http_build_query([
        'start_date' => $startDate,
        'end_date' => $endDate,
        'activity_name' => $activityName,
        'view' => $v,
    ]);
};
$roleLabel = static function (string $role): string {
    return match ($role) {
        'owner' => '创建者',
        'admin' => '管理员',
        default => '成员',
    };
};
?>

<div class="page-header">
    <div>
        <h1 class="page-title">签到看板 · <?= htmlspecialchars($team['name'] ?? '') ?></h1>
        <p class="page-sub"><?= htmlspecialchars($rangeText) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('/admin/teams') ?>">返回团队列表</a>
</div>

<div class="filter-bar">
    <form class="filter-form" method="get" action="<?= admin_url('/admin/teams/' . $tid . '/dashboard') ?>">
        <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
        <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" data-weekday-target="start-weekday" class="filter-input filter-date">
        <span id="start-weekday" class="filter-weekday"><?= $startWeekday ?></span>
        <span class="filter-weekday-sep">~</span>
        <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" data-weekday-target="end-weekday" class="filter-input filter-date">
        <span id="end-weekday" class="filter-weekday"><?= $endWeekday ?></span>
        <input type="text" name="activity_name" value="<?= htmlspecialchars($activityName) ?>" placeholder="活动名称（模糊搜索）" class="filter-input filter-grow">
        <button type="submit" class="btn btn-primary btn-sm">筛选</button>
        <button type="button" class="btn btn-ghost btn-sm" id="clear-filter">清空</button>
        <a href="<?= admin_url('/admin/teams/' . $tid . '/dashboard') ?>?view=<?= htmlspecialchars($view) ?>" class="btn btn-ghost btn-sm">重置</a>
        <a href="<?= admin_url('/admin/teams/' . $tid . '/export') ?>?<?= htmlspecialchars($exportQuery) ?>" class="btn btn-ghost btn-sm">导出 Excel</a>
    </form>
</div>

<?php if ($view === 'board'): ?>
    <div class="stats-grid stats-grid-3">
        <div class="stat-card stat-card-static">
            <div class="stat-body">
                <div class="stat-value"><?= count($members) ?></div>
                <div class="stat-label">成员</div>
            </div>
        </div>
        <div class="stat-card stat-card-static">
            <div class="stat-body">
                <div class="stat-value"><?= count($activities) ?></div>
                <div class="stat-label">活动</div>
            </div>
        </div>
        <div class="stat-card stat-card-static">
            <div class="stat-body">
                <div class="stat-value"><?= $totalCheckins ?></div>
                <div class="stat-label">签到次数</div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <div class="card-head-title">
            <div class="card-title">成员参与活动明细</div>
            <?php if ($view === 'excel'): ?>
                <div class="card-sub">与「导出 Excel」文件内容结构一致</div>
            <?php endif; ?>
        </div>
        <div class="view-switch">
            <a href="<?= htmlspecialchars($viewUrl('board')) ?>" class="<?= $view === 'board' ? 'active' : '' ?>">看板样式</a>
            <a href="<?= htmlspecialchars($viewUrl('excel')) ?>" class="<?= $view === 'excel' ? 'active' : '' ?>">导出样式</a>
        </div>
    </div>
    <?php if (empty($activities)): ?>
        <div class="empty-state">
            <p>该时间段内暂无活动</p>
        </div>
    <?php elseif ($view === 'board'): ?>
        <!-- 看板样式：管理端卡片风格的数据矩阵 -->
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th class="left">成员</th>
                    <th>角色</th>
                    <?php foreach ($activities as $activity): ?>
                        <th><?= htmlspecialchars($activity['title']) ?></th>
                    <?php endforeach; ?>
                    <th>合计</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td class="left"><?= htmlspecialchars($member['team_nickname'] ?: '未命名用户') ?></td>
                        <td><?= $roleLabel((string) $member['role']) ?></td>
                        <?php foreach ($activities as $activity): ?>
                            <td><?= $counts[(int) $member['user_id']][(int) $activity['id']] ?? 0 ?></td>
                        <?php endforeach; ?>
                        <td class="cell-strong"><?= $memberTotal[(int) $member['user_id']] ?? 0 ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="row-total">
                    <td class="left">活动合计</td>
                    <td>-</td>
                    <?php foreach ($activities as $activity): ?>
                        <td><?= $activityTotal[(int) $activity['id']] ?? 0 ?></td>
                    <?php endforeach; ?>
                    <td class="cell-strong"><?= $totalCheckins ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <!-- 导出样式：与导出 Excel 结构一致的网格 -->
        <div class="sheet-wrap">
            <table class="sheet-table">
                <thead>
                <tr>
                    <th>成员</th>
                    <th>角色</th>
                    <?php foreach ($activities as $activity): ?>
                        <th><?= htmlspecialchars($activity['title']) ?></th>
                    <?php endforeach; ?>
                    <th>合计</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($members as $member): ?>
                    <?php
                    // 导出样式下隐藏合计为 0 的成员行（不影响「活动合计」行，其统计自签到数据）
                    if (($memberTotal[(int) $member['user_id']] ?? 0) === 0) {
                        continue;
                    }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($member['team_nickname'] ?: '未命名用户') ?></td>
                        <td><?= $roleLabel((string) $member['role']) ?></td>
                        <?php foreach ($activities as $activity): ?>
                            <td><?= $counts[(int) $member['user_id']][(int) $activity['id']] ?? 0 ?></td>
                        <?php endforeach; ?>
                        <td class="sheet-strong"><?= $memberTotal[(int) $member['user_id']] ?? 0 ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="sheet-total">
                    <td>活动合计</td>
                    <td>-</td>
                    <?php foreach ($activities as $activity): ?>
                        <td><?= $activityTotal[(int) $activity['id']] ?? 0 ?></td>
                    <?php endforeach; ?>
                    <td class="sheet-strong"><?= $totalCheckins ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    'use strict';
    var weekdays = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];

    function updateWeekday(input) {
        var target = document.getElementById(input.dataset.weekdayTarget || '');
        if (!target) return;
        if (!input.value) {
            target.textContent = '';
            return;
        }
        var date = new Date(input.value + 'T00:00:00');
        target.textContent = isNaN(date.getTime()) ? '' : weekdays[date.getDay()];
    }

    document.querySelectorAll('input[type="date"][data-weekday-target]').forEach(function (input) {
        input.addEventListener('click', function () {
            if (typeof input.showPicker === 'function') {
                try { input.showPicker(); } catch (e) {}
            }
        });
        updateWeekday(input);
        input.addEventListener('change', function () {
            updateWeekday(input);
        });
    });

    // 清空按钮：清空日期与活动名称（仅清空表单内容，需再点「筛选」生效）
    var clearBtn = document.getElementById('clear-filter');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            var form = clearBtn.closest('form');
            if (!form) return;
            form.querySelectorAll('input[type="date"], input[type="text"]').forEach(function (input) {
                input.value = '';
                updateWeekday(input);
            });
        });
    }
})();
</script>
