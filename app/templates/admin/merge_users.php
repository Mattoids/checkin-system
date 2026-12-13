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
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="搜索用户名/昵称" class="filter-input">
            <button type="submit" class="btn btn-ghost btn-sm">筛选</button>
            <a href="<?= admin_url('/admin/users/merge') ?>" class="btn btn-ghost btn-sm">重置</a>
        </form>

        <?php if (empty($users)): ?>
            <div class="empty-state">
                <p><?= $search !== '' ? '没有匹配的用户' : '暂无用户' ?></p>
            </div>
        <?php else: ?>
            <form method="post" action="<?= admin_url('/admin/users/merge') ?>" onsubmit="return confirm('确定要合并这些账号吗？被合并的账号将删除，此操作不可恢复。');">
                <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

                <div class="form-group">
                    <label>保留账号（合并到的目标）<span class="req">*</span></label>
                    <select name="target_id" required>
                        <option value="">请选择保留账号</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id'] ?>">
                                <?= htmlspecialchars($displayName($u)) ?><?php if (($u['username'] ?? '') !== ''): ?> (@<?= htmlspecialchars($u['username']) ?>)<?php endif; ?> · <?= (int) $u['checkin_count'] ?> 次签到 · <?= (int) $u['team_count'] ?> 个团队
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>被合并账号（可多选，其数据将转移到保留账号后删除）<span class="req">*</span></label>
                    <div class="merge-user-list">
                        <?php foreach ($users as $u): ?>
                            <label class="merge-user-item">
                                <input type="checkbox" name="source_ids[]" value="<?= (int) $u['id'] ?>">
                                <span class="merge-user-name"><?= htmlspecialchars($displayName($u)) ?></span>
                                <?php if (($u['username'] ?? '') !== ''): ?>
                                    <span class="merge-user-sub">@<?= htmlspecialchars($u['username']) ?></span>
                                <?php endif; ?>
                                <span class="merge-user-stats"><?= (int) $u['checkin_count'] ?> 次签到 · <?= (int) $u['team_count'] ?> 个团队</span>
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