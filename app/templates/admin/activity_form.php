<?php
/**
 * 活动表单（创建/编辑共用）。
 * 依赖变量：$activity（编辑时为活动数组，创建时为 null）、$teams（团队列表）。
 */
$isEdit = !empty($activity);
$activity = is_array($activity) ? $activity : [];

$title = (string) ($activity['title'] ?? '');
$description = (string) ($activity['description'] ?? '');
$teamId = (int) ($activity['team_id'] ?? 0);
$checkinMode = (string) ($activity['checkin_mode'] ?? 'once');
$checkinTimes = (int) ($activity['checkin_times'] ?? 0);
$visibility = (string) ($activity['visibility'] ?? 'signed');

// datetime-local 输入框需要 "YYYY-MM-DDTHH:MM" 格式
$toLocal = static function (string $dt): string {
    $ts = $dt !== '' ? strtotime($dt) : false;
    return $ts ? date('Y-m-d\TH:i', $ts) : '';
};
$startValue = $toLocal((string) ($activity['start_time'] ?? ''));
$endValue = $toLocal((string) ($activity['end_time'] ?? ''));

$action = $isEdit
    ? admin_url('/admin/activities/' . rawurlencode((string) ($activity['act_id'] ?? '')) . '/update')
    : admin_url('/admin/activities/store');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= $isEdit ? '编辑活动' : '创建活动' ?></h1>
        <p class="page-sub"><?= $isEdit ? '修改活动信息后保存' : '创建一个新的签到活动' ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= admin_url('/admin/activities') ?>">返回列表</a>
</div>

<div class="card form-card">
    <form method="post" action="<?= $action ?>" class="form" autocomplete="off">
        <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

        <div class="form-group">
            <label>活动标题 <span class="req">*</span></label>
            <input type="text" name="title" value="<?= htmlspecialchars($title) ?>" placeholder="请输入活动标题" maxlength="100" required>
        </div>

        <div class="form-group">
            <label>活动说明</label>
            <textarea name="description" rows="3" placeholder="可选，最多 500 字"><?= htmlspecialchars($description) ?></textarea>
        </div>

        <div class="form-group">
            <label>所属团队</label>
            <select name="team_id">
                <option value="">全网活动（所有人可见）</option>
                <?php foreach ($teams as $team): ?>
                    <?php $selected = $teamId === (int) $team['id'] ? 'selected' : ''; ?>
                    <option value="<?= (int) $team['id'] ?>" <?= $selected ?>><?= htmlspecialchars($team['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="hint">不选择团队即为全网活动，所有人都可以看到并参与。</p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>签到模式</label>
                <select name="checkin_mode">
                    <option value="once" <?= $checkinMode === 'once' ? 'selected' : '' ?>>仅可签到一次</option>
                    <option value="daily" <?= $checkinMode === 'daily' ? 'selected' : '' ?>>每日可签到</option>
                </select>
            </div>
            <div class="form-group">
                <label>限制次数（0 不限）</label>
                <input type="number" name="checkin_times" value="<?= $checkinTimes ?>" min="0" placeholder="0">
            </div>
        </div>

        <div class="form-group">
            <label>签到记录可见范围</label>
            <select name="visibility">
                <option value="signed" <?= $visibility === 'signed' ? 'selected' : '' ?>>已签到人员可见</option>
                <option value="owner" <?= $visibility === 'owner' ? 'selected' : '' ?>>仅创建者可见</option>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>开始时间</label>
                <input type="datetime-local" name="start_time" value="<?= htmlspecialchars($startValue) ?>">
            </div>
            <div class="form-group">
                <label>结束时间</label>
                <input type="datetime-local" name="end_time" value="<?= htmlspecialchars($endValue) ?>">
            </div>
        </div>
        <p class="hint">开始/结束时间均留空表示活动长期有效；结束时间必须晚于开始时间。</p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? '保存修改' : '立即创建' ?></button>
            <a class="btn btn-ghost" href="<?= admin_url('/admin/activities') ?>">取消</a>
        </div>
    </form>
</div>