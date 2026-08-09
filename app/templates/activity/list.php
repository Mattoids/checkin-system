<?php $v = $this; ?>

<div class="card">
    <div class="card-title">创建新活动</div>
    <p class="meta" style="margin-bottom:12px;">快速发起一个新的签到活动</p>
    <a href="/activity/create" class="btn">创建活动</a>
</div>

<div class="card">
    <div class="card-title">我创建的活动</div>

    <?php if (empty($activities)): ?>
        <p class="meta">还没有创建活动</p>
    <?php else: ?>
        <div class="list-separated">
            <?php foreach ($activities as $activity): ?>
                <a class="list-item" href="/activity/<?= $activity['act_id'] ?>">
                    <div>
                        <?= $v->e($activity['title']) ?>
                        <div class="meta">
                            <?= $activity['team_id'] ? '团队活动' : '全网活动' ?>
                            <?php if ($activity['is_default']): ?> · <span class="badge">默认</span><?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
