<?php $v = $this; ?>

<?php if ($user): ?>

    <div class="card">
        <div class="user-bar">
            <img class="avatar" src="<?= $user['avatar'] ?: 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' ?>" alt="">
            <div>
                <div style="font-weight:600;"><?= $v->e($user['nickname'] ?: '未命名用户') ?></div>
                <div style="font-size:12px;color:#999;">ID: <?= $user['id'] ?></div>
            </div>
        </div>

        <div class="form-group">
            <label>修改用户名</label>
            <div style="display:flex;gap:8px;">
                <input type="text" name="nickname" value="<?= $v->e($user['nickname']) ?>" placeholder="用户名" style="flex:1;" maxlength="32">
                <button class="btn-sm js-save-name">保存</button>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">快捷入口</div>
        <div class="list-item">
            <a href="/activity/list">我的活动</a>
            <span><?= count($activities) ?></span>
        </div>
        <div class="list-item">
            <a href="/team/list">我的团队</a>
            <span><?= count($teams) ?></span>
        </div>
        <div class="list-item">
            <a href="/statistics">签到统计</a>
        </div>
    </div>

    <div class="card">
        <div class="card-title">最近签到</div>
        <?php if (empty($checkins)): ?>
            <p class="meta">暂无签到记录</p>
        <?php else: ?>
            <?php foreach (array_slice($checkins, 0, 5) as $c): ?>
                <div class="list-item">
                    <div><?= $v->e($c['activity_title']) ?></div>
                    <div class="meta"><?= date('m-d H:i', strtotime($c['checkin_at'])) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form class="card">
        <div class="card-title">保护密码</div>
        <div class="form-group">
            <label>用户名</label>
            <input type="text" name="username" value="<?= $v->e($user['username'] ?? '') ?>" readonly>
        </div>
        <?php if (!empty($user['password_hash'])): ?>
            <div class="form-group">
                <label>原密码</label>
                <input type="password" name="old_password" placeholder="请输入原密码">
            </div>
        <?php else: ?>
            <input type="hidden" name="old_password" value="">
        <?php endif; ?>
        <div class="form-group">
            <label><?= !empty($user['password_hash']) ? '新密码' : '设置密码' ?></label>
            <input type="password" name="new_password" placeholder="至少 4 位">
        </div>
        <button type="button" class="btn btn-sm js-save-password"><?= !empty($user['password_hash']) ? '修改密码' : '设置密码' ?></button>
    </form>

    <div class="card">
        <div class="card-title">微信一键登录</div>
        <?php if (!empty($user['openid'])): ?>
            <p class="meta">已绑定微信，可直接用微信一键登录本账号</p>
        <?php else: ?>
            <p class="meta">绑定后，用微信打开即可直接登录本账号，签到与团队数据不丢失</p>
            <button type="button" class="btn secondary btn-block js-bind-wechat" style="margin-top:8px;">绑定微信</button>
        <?php endif; ?>
    </div>

    <a href="/auth/logout" class="btn danger" style="margin-top:12px;">退出登录</a>
<?php else: ?>
    <div class="empty-state">
        <p>绑定用户名后即可管理个人资料、活动和团队</p>
        <button class="btn" data-require-auth style="margin-top:24px;">绑定用户名</button>
    </div>
<?php endif; ?>
