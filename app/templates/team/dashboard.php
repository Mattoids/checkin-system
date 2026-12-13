<?php
$v = $this;
$weekdays = ['日', '一', '二', '三', '四', '五', '六'];
$startWeekday = $startDate ? '周' . $weekdays[(int) date('w', strtotime($startDate))] : '';
$endWeekday = $endDate ? '周' . $weekdays[(int) date('w', strtotime($endDate))] : '';
$activityName = $activityName ?? '';
// 导出链接携带当前筛选条件，保证导出内容与页面展示一致
$exportQuery = http_build_query([
    'start_date' => $startDate,
    'end_date' => $endDate,
    'activity_name' => $activityName,
]);
?>

<div class="card">
    <div class="card-title">数据看板</div>
    <form method="get" class="form-row" style="margin-bottom:0;">
        <div class="form-group">
            <label>开始日期</label>
            <div style="display:flex;align-items:center;gap:8px;">
                <input type="date" name="start_date" value="<?= $v->e($startDate) ?>" data-weekday-target="start-weekday">
                <span id="start-weekday" class="meta"><?= $v->e($startWeekday) ?></span>
            </div>
        </div>
        <div class="form-group">
            <label>结束日期</label>
            <div style="display:flex;align-items:center;gap:8px;">
                <input type="date" name="end_date" value="<?= $v->e($endDate) ?>" data-weekday-target="end-weekday">
                <span id="end-weekday" class="meta"><?= $v->e($endWeekday) ?></span>
            </div>
        </div>
        <div class="form-group" style="grid-column: 1 / -1; margin-bottom: 0;">
            <label>活动名称</label>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <input type="text" name="activity_name" value="<?= $v->e($activityName) ?>" placeholder="模糊搜索活动名称" autocomplete="off" style="flex:1;min-width:0;">
                <button type="submit" class="btn-sm">筛选</button>
                <button type="button" id="clear-filter" class="btn-sm secondary">清空</button>
                <a href="/team/<?= $team['id'] ?>/dashboard" class="btn-sm secondary">重置</a>
                <a href="/team/<?= $team['id'] ?>/export?<?= $v->e($exportQuery) ?>" class="btn-sm secondary">导出 Excel</a>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">汇总</div>
    <div class="stats-grid">
        <div class="stat-box">
            <div class="stat-value"><?= count($members) ?></div>
            <div class="stat-label">成员</div>
        </div>
        <div class="stat-box">
            <div class="stat-value"><?= count($activities) ?></div>
            <div class="stat-label">活动</div>
        </div>
        <div class="stat-box">
            <div class="stat-value"><?= $totalCheckins ?></div>
            <div class="stat-label">签到次数</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-title">成员参与活动明细</div>
    <?php if (empty($activities)): ?>
        <p class="meta">暂无活动</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>成员</th>
                        <th>角色</th>
                        <?php foreach ($activities as $activity): ?>
                            <th><?= $v->e($activity['title']) ?></th>
                        <?php endforeach; ?>
                        <th>合计</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td><?= $v->e($member['team_nickname'] ?: '未命名用户') ?></td>
                            <td>
                                <?= match ($member['role']) {
                                    'owner' => '创建者',
                                    'admin' => '管理员',
                                    default => '成员',
                                } ?>
                            </td>
                            <?php foreach ($activities as $activity): ?>
                                <td><?= $counts[(int) $member['user_id']][(int) $activity['id']] ?? 0 ?></td>
                            <?php endforeach; ?>
                            <td style="font-weight:600;"><?= $memberTotal[(int) $member['user_id']] ?? 0 ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight:600;">
                        <td>活动合计</td>
                        <td>-</td>
                        <?php foreach ($activities as $activity): ?>
                            <td><?= $activityTotal[(int) $activity['id']] ?? 0 ?></td>
                        <?php endforeach; ?>
                        <td><?= $totalCheckins ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var weekdays = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];

    function updateWeekday(input) {
        var targetId = input.dataset.weekdayTarget;
        if (!targetId) return;
        var target = document.getElementById(targetId);
        if (!target) return;
        if (!input.value) {
            target.textContent = '';
            return;
        }
        var date = new Date(input.value + 'T00:00:00');
        if (isNaN(date.getTime())) {
            target.textContent = '';
            return;
        }
        target.textContent = weekdays[date.getDay()];
    }

    document.querySelectorAll('input[type="date"][data-weekday-target]').forEach(function (input) {
        input.addEventListener('click', function () {
            if (typeof input.showPicker === 'function') {
                try {
                    input.showPicker();
                } catch (e) {}
            }
        });
        updateWeekday(input);
        input.addEventListener('change', function () {
            updateWeekday(input);
        });
    });

    // 「清空」按钮：仅清空筛选表单内容（日期/活动名称/星期提示），需再点「筛选」生效
    var clearBtn = document.getElementById('clear-filter');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            clearBtn.form.querySelectorAll('input[type="date"], input[type="text"]').forEach(function (input) {
                input.value = '';
                updateWeekday(input);
            });
        });
    }
})();
</script>
