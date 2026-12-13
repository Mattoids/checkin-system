<?php
$v = $this;
$activityId = $activity['act_id'] ?? '';
$now = date('Y-m-d H:i:s');

if (!$activity) {
    $buttonText = '无活动';
    $buttonDisabled = true;
    $buttonClass = 'disabled';
} elseif (!empty($activity['end_time']) && $activity['end_time'] < $now) {
    $buttonText = '已结束';
    $buttonDisabled = true;
    $buttonClass = 'disabled';
} elseif (!empty($activity['start_time']) && $activity['start_time'] > $now) {
    $buttonText = '未开始';
    $buttonDisabled = true;
    $buttonClass = 'disabled';
} elseif (!$user) {
    // 未登录：显示可点击的「登录」按钮，点击引导登录（js-checkin 会弹出登录框），
    // 而不是灰掉的「不可签到」——团队活动未登录时 canAccess 为 false，会走到这里。
    $buttonText = '登录';
    $buttonDisabled = false;
    $buttonClass = '';
} elseif (!$canAccess) {
    // 已登录但无权访问（如非团队成员）
    $buttonText = '不可签到';
    $buttonDisabled = true;
    $buttonClass = 'disabled';
} elseif ($activity['checkin_mode'] === 'once' && $checkedIn) {
    $buttonText = '已签到';
    $buttonDisabled = true;
    $buttonClass = 'disabled';
} elseif ($activity['checkin_mode'] === 'daily' && $todayCheckedIn) {
    $buttonText = '已签到';
    $buttonDisabled = true;
    $buttonClass = 'disabled';
} else {
    $buttonText = '签到';
    $buttonDisabled = false;
    $buttonClass = '';
}
?>

<div class="card">
    <div class="card-title"><?= $v->e($activity['title'] ?? '') ?></div>
    <p style="color:#666;font-size:14px;"><?= nl2br($v->e($activity['description'] ?? '')) ?></p>

    <div style="margin-top:12px;font-size:13px;color:#999;">
        <?php if (!empty($activity['team_id'])): ?>
            <span class="badge">团队活动</span>
        <?php else: ?>
            <span class="badge gray">全网活动</span>
        <?php endif; ?>
        <?php if (!empty($activity['is_default'])): ?>
            <span class="badge">默认</span>
        <?php endif; ?>
    </div>

    <div style="margin-top:12px;font-size:13px;color:#666;">
        <p>签到模式：<?= ($activity['checkin_mode'] ?? 'once') === 'daily' ? '每日签到' : '仅可签到一次' ?></p>
        <?php if (($activity['checkin_times'] ?? 0) > 0): ?>
            <p>限制次数：<?= (int)$activity['checkin_times'] ?> 次</p>
        <?php endif; ?>
        <?php if (!empty($activity['start_time']) || !empty($activity['end_time'])): ?>
            <p>活动时间：<?= $activity['start_time'] ?: '不限' ?> ~ <?= $activity['end_time'] ?: '不限' ?></p>
        <?php endif; ?>
    </div>

    <div class="checkin-action">
        <button class="checkin-btn <?= $buttonClass ?> js-checkin"
                data-url="/checkin/<?= $activityId ?>"
                data-visibility="<?= $v->e($activity['visibility'] ?? 'signed') ?>"
                <?= $buttonDisabled ? 'disabled' : '' ?>>
            <span class="checkin-btn-text"><?= $buttonText ?></span>
        </button>
    </div>
</div>
