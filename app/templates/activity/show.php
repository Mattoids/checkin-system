<?php $v = $this; ?>

<div class="card">
    <div class="card-title"><?= $v->e($activity['title']) ?></div>
    <p style="color:#666;font-size:14px;"><?= nl2br($v->e($activity['description'])) ?></p>

    <div class="stats-grid">
        <div class="stat-box">
            <div class="stat-value"><?= count($checkins) ?></div>
            <div class="stat-label">已签到</div>
        </div>
        <div class="stat-box">
            <div class="stat-value"><?= $activity['checkin_mode'] === 'daily' ? '每日' : '一次' ?></div>
            <div class="stat-label">模式</div>
        </div>
        <div class="stat-box">
            <div class="stat-value"><?= $activity['team_id'] ? '团队' : '全网' ?></div>
            <div class="stat-label">类型</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-title">分享链接</div>
    <input type="text" value="<?= $v->e($shareUrl) ?>" readonly style="width:100%;padding:8px;border:1px solid #eee;border-radius:6px;">
    <button class="btn" style="margin-top:10px;" onclick="copyLink()">复制链接</button>
</div>

<?php if ($isCreator): ?>
    <div class="card">
        <div class="card-title">管理</div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php if ($activity['team_id']): ?>
                <button class="btn-sm js-set-default"
                        data-url="/activity/<?= $activity['act_id'] ?>/set-default"
                        data-title="<?= $v->e($activity['title']) ?>"
                        data-current-default="<?= $v->e($currentDefaultTitle ?: '无') ?>">设为默认</button>
            <?php endif; ?>
            <a href="/activity/<?= $activity['act_id'] ?>/edit" class="btn-sm secondary">编辑</a>
            <a href="/activity/<?= $activity['act_id'] ?>/merge" class="btn-sm secondary">合并</a>
            <a href="/activity/<?= $activity['act_id'] ?>/draw" class="btn-sm secondary">抽奖</a>
            <button class="btn-sm danger js-delete-activity" data-url="/activity/<?= $activity['act_id'] ?>/delete">删除</button>
        </div>
    </div>
<?php endif; ?>

<?php if ($latestUserDraw || $latestNumberDraw): ?>
    <div class="card">
        <div class="card-title">中奖结果</div>
        <?php if ($latestUserDraw): ?>
            <?php $userResult = json_decode($latestUserDraw['result'], true); ?>
            <div style="margin-bottom:10px;">
                <span class="badge">用户抽奖</span>
                <?php foreach ($userResult['winners'] ?? [] as $winner): ?>
                    <span style="margin-left:8px;font-weight:600;"><?= $v->e($winner['nickname'] ?? '未知用户') ?></span>
                    <span class="meta" style="margin-left:6px;">(ID:<?= (int) ($winner['user_id'] ?? 0) ?>)</span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($latestNumberDraw): ?>
            <?php $numberResult = json_decode($latestNumberDraw['result'], true); ?>
            <div>
                <span class="badge gray">数字抽奖</span>
                <?php foreach ($numberResult['numbers'] ?? [] as $item): ?>
                    <span style="margin-left:8px;font-weight:600;"><?= (int) ($item['number'] ?? 0) ?></span>
                    <?php if (!empty($item['remark'])): ?>
                        <span class="meta" style="margin-left:4px;">(<?= $v->e($item['remark']) ?>)</span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($canCheckIn): ?>
    <a href="/checkin/<?= $activity['act_id'] ?>" class="btn">去签到</a>
<?php endif; ?>

<div class="card">
    <div class="card-title">签到记录</div>
    <?php if (!$canViewCheckins): ?>
        <p class="meta">签到记录仅创建者或已签到人员可见</p>
    <?php elseif (empty($checkins)): ?>
        <p class="meta">暂无签到记录</p>
    <?php else: ?>
        <?php foreach ($checkins as $c): ?>
            <div class="list-item">
                <div>
                    <?= $v->e($c['nickname']) ?>
                    <div class="meta"><?= $c['checkin_at'] ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function copyLink() {
    var input = document.querySelector('input[value^="http"]');
    input.select();
    document.execCommand('copy');
    alert('链接已复制');
}
</script>
