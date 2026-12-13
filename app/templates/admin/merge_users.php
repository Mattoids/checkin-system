<?php
/**
 * 合并用户页：选择保留账号与被合并账号。
 * 依赖变量：$users、$search。
 */
$users = $users ?? [];
$search = $search ?? '';

$displayName = static function (array $u): string {
    $name = trim((string) ($u['nickname'] ?? ''));
    if ($name === '') {
        $name = trim((string) ($u['username'] ?? ''));
    }
    return $name !== '' ? $name : ('#' . (int) $u['id']);
};

$teamNicknameText = static function (array $u): string {
    // 以「团队名·昵称」格式展示，避免同一用户在不同团队昵称不同时产生歧义
    $parts = [];
    foreach (($u['team_nicknames'] ?? []) as $n) {
        $parts[] = $n['team_name'] . '·' . $n['nickname'];
    }
    return implode('、', $parts);
};

$optionLabel = static function (array $u) use ($displayName, $teamNicknameText): string {
    // 与列表行一致：名称 | 签到次数 | 团队 | 队内昵称
    $label = $displayName($u);
    if (($u['username'] ?? '') !== '') {
        $label .= ' (@' . $u['username'] . ')';
    }
    $label .= ' | ' . (int) $u['checkin_count'] . ' 次签到 | ' . (int) $u['team_count'] . ' 个团队';
    $nicks = $teamNicknameText($u);
    if ($nicks !== '') {
        $label .= ' | ' . $nicks;
    }
    return $label;
};
?>

<div class="page-header">
    <div>
        <h1 class="page-title">合并用户</h1>
        <p class="page-sub">将多个账号的数据合并到一个保留账号，被合并账号将删除</p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('/admin/users') ?>">返回用户列表</a>
</div>

<div class="card">
    <div class="card-head">
        <div class="card-title">合并说明</div>
    </div>
    <div class="form-card">
        <div class="hint" style="margin-bottom:16px;">
            被合并的账号将删除，其签到记录、团队归属、创建的活动 / 团队将转移到保留账号。
            若两个账号对同一活动 + 日期都有签到，或同属一个团队，则保留账号的数据优先。此操作不可恢复。
        </div>

        <form method="get" action="<?= admin_url('/admin/users/merge') ?>" class="filter-form" style="margin-bottom:16px;">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索用户名/昵称/团队内昵称" class="filter-input">
            <button type="submit" class="btn btn-ghost btn-sm">筛选</button>
            <a href="<?= admin_url('/admin/users/merge') ?>" class="btn btn-ghost btn-sm">重置</a>
        </form>

        <?php if (empty($users)): ?>
            <div class="empty-state">
                <p><?= $search !== '' ? '没有匹配的用户' : '暂无用户' ?></p>
            </div>
        <?php else: ?>
            <form class="merge-form" method="post" action="<?= admin_url('/admin/users/merge') ?>">
                <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

                <div class="form-group">
                    <label>保留账号（合并到的目标）<span class="req">*</span></label>
                    <select name="target_id" required>
                        <option value="">请选择保留账号（请先勾选下方账号）</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>被合并账号（可多选，其数据将转移到保留账号后删除）<span class="req">*</span></label>
                    <div class="merge-user-list">
                        <?php foreach ($users as $u): ?>
                            <label class="merge-user-item">
                                <input type="checkbox" name="source_ids[]" value="<?= (int) $u['id'] ?>" data-label="<?= htmlspecialchars($optionLabel($u), ENT_QUOTES) ?>">
                                <span class="merge-user-name"><?= htmlspecialchars($displayName($u)) ?><?php if (($u['username'] ?? '') !== ''): ?> <span class="merge-user-sub">@<?= htmlspecialchars($u['username']) ?></span><?php endif; ?></span>
                                <span class="merge-user-sep">|</span>
                                <span class="merge-user-stats"><?= (int) $u['checkin_count'] ?> 次签到</span>
                                <span class="merge-user-sep">|</span>
                                <span class="merge-user-stats"><?= (int) $u['team_count'] ?> 个团队</span>
                                <?php if (!empty($u['team_nicknames'])): ?>
                                    <span class="merge-user-sep">|</span>
                                    <span class="merge-user-nicks"><?= htmlspecialchars($teamNicknameText($u)) ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">确认合并</button>
                    <a class="btn btn-ghost" href="<?= admin_url('/admin/users') ?>">取消</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    'use strict';

    var form = document.querySelector('.merge-form');
    if (!form) return;

    var targetSelect = form.querySelector('select[name="target_id"]');
    var checkboxes = Array.prototype.slice.call(form.querySelectorAll('input[name="source_ids[]"]'));

    function getChecked() {
        return checkboxes.filter(function (cb) { return cb.checked; });
    }

    // 保留账号下拉仅展示下方已勾选的账号；未勾选时仅保留占位项
    function syncTargetOptions() {
        var prevValue = targetSelect.value;
        while (targetSelect.options.length > 1) {
            targetSelect.remove(1);
        }

        var checked = getChecked();
        checked.forEach(function (cb) {
            var opt = document.createElement('option');
            opt.value = cb.value;
            opt.textContent = cb.getAttribute('data-label') || cb.value;
            targetSelect.appendChild(opt);
        });

        // 若原选中的保留账号仍被勾选则保持选中，否则清空
        var stillChecked = checked.some(function (cb) { return cb.value === prevValue; });
        targetSelect.value = stillChecked ? prevValue : '';
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', syncTargetOptions);
    });
    syncTargetOptions();

    form.addEventListener('submit', function (e) {
        var checked = getChecked();
        if (checked.length < 2) {
            e.preventDefault();
            alert('请至少勾选 2 个账号（1 个保留账号 + 至少 1 个被合并账号）');
            return;
        }
        if (!targetSelect.value) {
            e.preventDefault();
            alert('请选择保留账号');
            return;
        }
        if (!confirm('确定要合并这些账号吗？被合并的账号将删除，此操作不可恢复。')) {
            e.preventDefault();
        }
    });
})();
</script>