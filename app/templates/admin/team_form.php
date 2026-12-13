<?php
/**
 * 团队表单（创建/编辑共用）。
 * 依赖变量：$team（编辑时为团队数组，创建时为 null）。
 */
$isEdit = !empty($team);
$team = is_array($team) ? $team : [];

$name = (string) ($team['name'] ?? '');
$code = (string) ($team['team_code'] ?? '');

$action = $isEdit
    ? admin_url('/admin/teams/' . (int) ($team['id'] ?? 0) . '/update')
    : admin_url('/admin/teams/store');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $isEdit ? '编辑团队' : '创建团队' ?></h1>
        <p class="page-sub"><?= $isEdit ? '修改团队名称' : '创建一个新的团队' ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('/admin/teams') ?>">返回列表</a>
</div>

<div class="card form-card">
    <?php if ($isEdit): ?>
        <div class="form-group">
            <label>团队 ID</label>
            <input type="text" value="<?= (int) ($team['id'] ?? 0) ?>" disabled>
        </div>
        <div class="form-group">
            <label>邀请码</label>
            <div class="code-preview"><?= htmlspecialchars($code) ?></div>
            <p class="hint">邀请码用于用户加入团队，格式：/team/join/<?= htmlspecialchars($code) ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $action ?>" class="form" autocomplete="off">
        <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

        <div class="form-group">
            <label>团队名称 <span class="req">*</span></label>
            <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" placeholder="请输入团队名称" maxlength="100" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? '保存修改' : '立即创建' ?></button>
            <a class="btn btn-ghost" href="<?= admin_url('/admin/teams') ?>">取消</a>
        </div>
    </form>
</div>