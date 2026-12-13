<div class="empty-state">
    <p>暂无可签到活动</p>
    <?php if (!empty($user)): ?>
        <a href="/activity/create" class="btn" style="margin-top: 24px;">创建活动</a>
    <?php else: ?>
        <button type="button" class="btn" data-require-auth style="margin-top: 24px;">登录</button>
    <?php endif; ?>
</div>
