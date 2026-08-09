<?php $v = $this; ?>

<?php if ($isMember): ?>
    <div class="card">
        <div class="card-title">创建团队活动</div>
        <p class="meta" style="margin-bottom:12px;">为该团队发起一个新的签到活动</p>
        <a href="/activity/create?team_id=<?= $team['id'] ?>" class="btn">创建团队活动</a>
    </div>

    <?php if ($canManage): ?>
        <div class="card">
            <div class="card-title">活动管理</div>
            <p class="meta" style="margin-bottom:12px;">查看并管理本团队所有活动（包括成员创建的活动）</p>
            <a href="/team/<?= $team['id'] ?>/activities" class="btn secondary">管理全部活动</a>
            <a href="/team/<?= $team['id'] ?>/dashboard" class="btn secondary" style="margin-top:8px;">数据看板</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="card">
    <div class="card-title"><?= $v->e($team['name']) ?></div>
    <p style="font-size:13px;color:#999;">邀请码：<?= $team['team_code'] ?></p>

    <?php if ($isMember): ?>
        <div class="form-group" style="margin-top:12px;">
            <label>邀请链接</label>
            <input type="text" id="invite-link" value="<?= $v->e($inviteUrl) ?>" readonly>
        </div>
        <button class="btn" onclick="copyInvite()">复制邀请链接</button>
    <?php else: ?>
        <button class="btn" data-require-auth data-url="/team/join/<?= $team['team_code'] ?>">加入团队</button>
    <?php endif; ?>
</div>

<?php if ($isMember): ?>
    <div class="card">
        <div class="card-title">我在本团队的显示名</div>
        <div style="display:flex;gap:8px;">
            <input type="text" name="display_name" value="<?= $v->e($myMember['team_nickname'] ?? '') ?>" placeholder="团队内显示名" maxlength="64" style="flex:1;">
            <button class="btn-sm js-save-team-display-name" data-url="/team/<?= $team['id'] ?>/display-name">保存</button>
        </div>
    </div>

    <div class="card">
        <div class="card-title">团队备注（仅自己可见）</div>
        <div style="display:flex;gap:8px;">
            <input type="text" name="team_remark" value="<?= $v->e($myMember['team_remark'] ?? '') ?>" placeholder="给这个团队起个备注名" maxlength="100" style="flex:1;">
            <button class="btn-sm js-save-team-remark" data-url="/team/<?= $team['id'] ?>/remark">保存</button>
        </div>
    </div>

    <div class="card">
        <div class="card-title">成员（<?= count($members) ?>）</div>
        <?php foreach ($members as $member): ?>
            <?php
            $memberRole = trim((string)($member['role'] ?? ''));
            $memberUserId = (int) $member['user_id'];
            $currentUserId = (int) $user['id'];
            $isSelf = $memberUserId === $currentUserId;
            ?>
            <div class="list-item">
                <div>
                    <?= $v->e($member['team_nickname'] ?: '未命名用户') ?>
                    <?php if ($canManage && !$isSelf): ?>
                        <span class="meta" style="margin-left:8px;">ID:<?= $member['user_id'] ?></span>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:6px;align-items:center;">
                    <span class="badge gray">
                        <?= match ($memberRole) {
                            'owner' => '创建者',
                            'admin' => '管理员',
                            default => '成员',
                        } ?>
                    </span>
                    <?php if ($canManage && !$isSelf && ($isOwner || $memberRole === 'member')): ?>
                        <button class="btn-sm danger js-kick-member" data-user-id="<?= $member['user_id'] ?>" data-url="/team/<?= $team['id'] ?>/kick">移除</button>
                    <?php endif; ?>
                    <?php if ($isOwner && !$isSelf): ?>
                        <button class="btn-sm secondary js-transfer-owner" data-user-id="<?= $member['user_id'] ?>" data-url="/team/<?= $team['id'] ?>/transfer">转让</button>
                    <?php endif; ?>
                    <?php if ($isOwner && !$isSelf && $memberRole === 'member'): ?>
                        <button class="btn-sm js-set-admin" data-user-id="<?= $member['user_id'] ?>" data-url="/team/<?= $team['id'] ?>/set-admin">设为管理员</button>
                    <?php endif; ?>
                    <?php if ($isOwner && !$isSelf && $memberRole === 'admin'): ?>
                        <button class="btn-sm secondary js-unset-admin" data-user-id="<?= $member['user_id'] ?>" data-url="/team/<?= $team['id'] ?>/unset-admin">取消管理员</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-title">团队活动</div>
        <?php if (empty($activities)): ?>
            <p class="meta">暂无活动</p>
        <?php else: ?>
            <?php
            $currentDefaultTitle = '';
            foreach ($activities as $a) {
                if (!empty($a['is_default'])) {
                    $currentDefaultTitle = $a['title'];
                    break;
                }
            }
            ?>
            <?php foreach ($activities as $activity): ?>
                <?php if ($canManage): ?>
                    <div class="list-item">
                        <div>
                            <?= $v->e($activity['title']) ?>
                            <?php if ($activity['is_default']): ?>
                                <span class="badge" style="margin-left:6px;">默认</span>
                            <?php endif; ?>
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
                <?php else: ?>
                    <a class="list-item" href="/activity/<?= $activity['act_id'] ?>">
                        <div>
                            <?= $v->e($activity['title']) ?>
                            <?php if ($activity['is_default']): ?>
                                <span class="badge" style="margin-left:6px;">默认</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!$isOwner): ?>
        <button class="btn danger js-leave-team" data-url="/team/<?= $team['id'] ?>/leave">退出团队</button>
    <?php endif; ?>
<?php else: ?>
    <div class="card">
        <p class="meta">加入团队后即可查看成员和活动</p>
    </div>
<?php endif; ?>

<script>
function copyInvite() {
    var input = document.getElementById('invite-link');
    input.select();
    document.execCommand('copy');
    alert('链接已复制');
}
</script>
