<?php $v = $this; ?>

<div class="card">
    <div class="card-title">创建新团队</div>
    <p class="meta" style="margin-bottom:12px;">创建团队后即可邀请成员并发起团队活动</p>
    <a href="/team/create" class="btn">创建团队</a>
</div>

<div class="card">
    <div class="card-title">我的团队</div>

    <?php if (empty($teams)): ?>
        <p class="meta">还没有加入团队</p>
    <?php else: ?>
        <div class="list-separated">
            <?php foreach ($teams as $team): ?>
                <a class="list-item" href="/team/<?= $team['id'] ?>">
                    <div>
                        <?= $v->e($team['team_remark'] ?: $team['name']) ?>
                        <?php if (!empty($team['team_remark'])): ?>
                            <span class="meta" style="margin-left:6px;">(<?= $v->e($team['name']) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <span class="badge gray">
                        <?= match ($team['role']) {
                            'owner' => '创建者',
                            'admin' => '管理员',
                            default => '成员',
                        } ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
