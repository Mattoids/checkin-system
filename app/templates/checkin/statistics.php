<?php $v = $this; ?>

<?php if (empty($activities)): ?>
    <div class="empty-state">
        <p>暂无可见活动</p>
        <?php if (!empty($user)): ?>
            <a href="/activity/create" class="btn" style="margin-top:24px;">创建活动</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-title">活动统计</div>
        <?php foreach ($activities as $activity): ?>
            <a class="list-item" href="/activity/<?= $activity['act_id'] ?>?nav=statistics">
                <div>
                    <?= $v->e($activity['title']) ?>
                    <div class="meta">
                        总签到 <?= $activity['total'] ?> · 我已签 <?= $activity['my_total'] ?>
                        <?php if ($activity['is_default']): ?> · <span class="badge">默认</span><?php endif; ?>
                    </div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
