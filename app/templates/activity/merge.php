<?php $v = $this; ?>

<?php if ((int)$target['creator_id'] !== (int)($user['id'] ?? 0)): ?>
    <div class="empty-state">
        <p>无权操作此活动</p>
    </div>
<?php else: ?>

<div class="card">
    <div class="card-title">合并到「<?= $v->e($target['title']) ?>」</div>
    <p style="color:#666;font-size:13px;margin-bottom:12px;">
        选择源活动，将其签到用户合并到本活动，相同用户自动去重保留最早记录。
    </p>

    <form id="merge-form" data-url="/activity/<?= $target['act_id'] ?>/merge">
        <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">
        <div class="form-group">
            <label>源活动</label>
            <select name="source_id" required>
                <option value="">请选择</option>
                <?php foreach ($activities as $activity): ?>
                    <?php if ((int)$activity['id'] === (int)$target['id']) continue; ?>
                    <option value="<?= $activity['id'] ?>"><?= $v->e($activity['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn js-merge-activity">确认合并</button>
    </form>
</div>

<?php endif; ?>
