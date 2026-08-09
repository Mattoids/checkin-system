<?php $v = $this; ?>

<div class="card">
    <div class="card-title"><?= $v->e($team['name']) ?> - 全部活动</div>
    <a href="/activity/create?team_id=<?= $team['id'] ?>" class="btn" style="margin-bottom:12px;">创建团队活动</a>
    <p class="meta">在这里可以管理本团队所有活动，包括他人创建的活动</p>
</div>

<div class="card">
    <div class="card-title">活动列表</div>

    <?php if (empty($activities)): ?>
        <p class="meta">暂无活动</p>
    <?php else: ?>
        <?php foreach ($activities as $activity): ?>
            <div class="list-item">
                <div>
                    <a href="/activity/<?= $activity['act_id'] ?>"><?= $v->e($activity['title']) ?></a>
                    <?php if ($activity['is_default']): ?>
                        <span class="badge" style="margin-left:6px;">默认</span>
                    <?php endif; ?>
                    <div class="meta">
                        创建者 ID：<?= (int)$activity['creator_id'] ?> · <?= $activity['checkin_mode'] === 'daily' ? '每日签到' : '仅一次' ?>
                    </div>
                </div>
                <div style="display:flex;gap:6px;align-items:center;">
                    <button class="btn-sm js-set-default"
                            data-url="/activity/<?= $activity['act_id'] ?>/set-default"
                            data-title="<?= $v->e($activity['title']) ?>"
                            data-current-default="<?= $v->e($currentDefaultTitle ?: '无') ?>">设为默认</button>
                    <a href="/activity/<?= $activity['act_id'] ?>/edit" class="btn-sm secondary">编辑</a>
                    <button class="btn-sm danger js-delete-activity" data-url="/activity/<?= $activity['act_id'] ?>/delete">删除</button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
