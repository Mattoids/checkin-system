<?php
$v = $this;
$isEdit = !empty($activity);

$weekdays = ['日', '一', '二', '三', '四', '五', '六'];

$startDate = '';
$startTime = '';
$startDisplay = '';
$startWeekday = '';
$endDate = '';
$endTime = '';
$endDisplay = '';
$endWeekday = '';

if ($isEdit && !empty($activity['start_time'])) {
    $startDate = date('Y-m-d', strtotime($activity['start_time']));
    $startTime = date('H:i', strtotime($activity['start_time']));
    $startWeekday = '周' . $weekdays[(int) date('w', strtotime($activity['start_time']))];
    $startDisplay = $startDate . ' ' . $startTime . ' ' . $startWeekday;
}
if ($isEdit && !empty($activity['end_time'])) {
    $endDate = date('Y-m-d', strtotime($activity['end_time']));
    $endTime = date('H:i', strtotime($activity['end_time']));
    $endWeekday = '周' . $weekdays[(int) date('w', strtotime($activity['end_time']))];
    $endDisplay = $endDate . ' ' . $endTime . ' ' . $endWeekday;
}
?>

<?php if ($isEdit && empty($canManage)): ?>
    <div class="empty-state">
        <p>无权操作此活动</p>
    </div>
<?php else: ?>

<div class="card">
    <div class="card-title"><?= $isEdit ? '修改活动' : '创建活动' ?></div>

    <form id="activity-form">
        <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

        <div class="form-group">
            <label>活动标题</label>
            <input type="text" name="title" value="<?= $isEdit ? $v->e($activity['title']) : '' ?>" placeholder="请输入活动标题" required>
        </div>

        <div class="form-group">
            <label>活动说明</label>
            <textarea name="description" rows="3" placeholder="可选"><?= $isEdit ? $v->e($activity['description']) : '' ?></textarea>
        </div>

        <div class="form-group">
            <label>所属团队（空为全网活动）</label>
            <select name="team_id">
                <option value="">全网活动（不支持设为默认）</option>
                <?php foreach ($teams as $team): ?>
                    <?php $selected = ($isEdit && (int)$activity['team_id'] === (int)$team['id']) || (!$isEdit && (string)($defaultTeamId ?? '') === (string)$team['id']) ? 'selected' : ''; ?>
                    <option value="<?= $team['id'] ?>" <?= $selected ?>>
                        <?= $v->e($team['team_remark'] ?: $team['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>签到模式</label>
                <select name="checkin_mode">
                    <option value="once" <?= $isEdit && $activity['checkin_mode'] === 'once' ? 'selected' : '' ?>>仅可签到一次</option>
                    <option value="daily" <?= $isEdit && $activity['checkin_mode'] === 'daily' ? 'selected' : '' ?>>每日可签到</option>
                </select>
            </div>
            <div class="form-group">
                <label>限制次数（0 不限）</label>
                <input type="number" name="checkin_times" value="<?= $isEdit ? (int)$activity['checkin_times'] : 0 ?>" min="0">
            </div>
        </div>

        <div class="form-group">
            <label>签到记录可见范围</label>
            <select name="visibility">
                <option value="signed" <?= $isEdit && ($activity['visibility'] ?? 'signed') === 'signed' ? 'selected' : '' ?>>已签到人员可见</option>
                <option value="owner" <?= $isEdit && ($activity['visibility'] ?? '') === 'owner' ? 'selected' : '' ?>>仅创建者可见</option>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group datetime-group">
                <label>开始时间</label>
                <input type="hidden" name="start_time" id="start-time-hidden" value="<?= $isEdit && $activity['start_time'] ? str_replace(' ', 'T', substr($activity['start_time'], 0, 16)) : '' ?>">
                <input type="date" id="start-date" class="picker-input" data-picker-group="start" data-picker-type="date" value="<?= $v->e($startDate) ?>" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;">
                <input type="time" id="start-time" class="picker-input" data-picker-group="start" data-picker-type="time" value="<?= $v->e($startTime) ?>" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;">
                <div class="datetime-picker-trigger" data-picker-group="start" style="display:flex;align-items:center;gap:8px;">
                    <input type="text" id="start-display" readonly placeholder="请选择日期时间" value="<?= $v->e($startDisplay) ?>" style="flex:1;">
                    <span id="start-weekday" class="meta"><?= $v->e($startWeekday) ?></span>
                </div>
            </div>
            <div class="form-group datetime-group">
                <label>结束时间</label>
                <input type="hidden" name="end_time" id="end-time-hidden" value="<?= $isEdit && $activity['end_time'] ? str_replace(' ', 'T', substr($activity['end_time'], 0, 16)) : '' ?>">
                <input type="date" id="end-date" class="picker-input" data-picker-group="end" data-picker-type="date" value="<?= $v->e($endDate) ?>" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;">
                <input type="time" id="end-time" class="picker-input" data-picker-group="end" data-picker-type="time" value="<?= $v->e($endTime) ?>" tabindex="-1" style="position:absolute;opacity:0;pointer-events:none;">
                <div class="datetime-picker-trigger" data-picker-group="end" style="display:flex;align-items:center;gap:8px;">
                    <input type="text" id="end-display" readonly placeholder="请选择日期时间" value="<?= $v->e($endDisplay) ?>" style="flex:1;">
                    <span id="end-weekday" class="meta"><?= $v->e($endWeekday) ?></span>
                </div>
            </div>
        </div>

        <?php if (!$isEdit): ?>
        <div class="form-group">
            <label class="toggle-switch">
                <span class="toggle-label">批量创建</span>
                <input type="checkbox" name="enable_batch" value="1" id="enable-batch">
                <span class="toggle-slider"></span>
            </label>
        </div>

        <div id="batch-options" style="display:none;">
            <div class="form-group">
                <label>活动数量</label>
                <input type="number" name="batch_count" value="2" min="2" max="20">
            </div>
            <div class="form-group">
                <label>批量后缀（可选）</label>
                <input type="text" name="batch_suffix" placeholder="默认：1、2、3... 自定义用英文逗号或 | 分隔">
                <p class="meta">留空时使用默认顺序编号；自定义时后缀数量须与活动数量一致。</p>
            </div>
            <div class="form-group">
                <label class="toggle-switch">
                    <span class="toggle-label">第一个设为默认，结束后自动切换到下一个</span>
                    <input type="checkbox" name="batch_auto_default" value="1">
                    <span class="toggle-slider"></span>
                </label>
            </div>
            <p class="meta">批量创建时，请填写第一个活动的开始/结束时间，系统会按此时长依次生成后续活动。</p>
        </div>
        <?php endif; ?>

        <button type="submit" class="btn"><?= $isEdit ? '保存修改' : '立即创建' ?></button>
    </form>
</div>

<script>
(function () {
    var form = document.getElementById('activity-form');
    var enableBatch = document.getElementById('enable-batch');
    var batchOptions = document.getElementById('batch-options');
    var weekdays = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];

    var pickerState = { start: { date: '', time: '' }, end: { date: '', time: '' } };
    var openingPicker = false;

    function isTouchDevice() {
        return 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    }

    function openPicker(group, type) {
        var input = document.querySelector('.picker-input[data-picker-group="' + group + '"][data-picker-type="' + type + '"]');
        if (!input) return;
        input.focus();
        input.click();
        if (!isTouchDevice() && typeof input.showPicker === 'function') {
            try {
                input.showPicker();
            } catch (e) {}
        }
    }

    function updateDisplay(group) {
        var state = pickerState[group];
        var display = document.getElementById(group + '-display');
        var hidden = document.getElementById(group + '-time-hidden');
        var weekdaySpan = document.getElementById(group + '-weekday');
        if (!display || !hidden) return;

        if (state.date && state.time) {
            var date = new Date(state.date + 'T' + state.time);
            var weekday = isNaN(date.getTime()) ? '' : weekdays[date.getDay()];
            display.value = state.date + ' ' + state.time + (weekday ? ' ' + weekday : '');
            hidden.value = state.date + 'T' + state.time;
            if (weekdaySpan) weekdaySpan.textContent = weekday;
        } else {
            display.value = '';
            hidden.value = '';
            if (weekdaySpan) weekdaySpan.textContent = '';
        }
    }

    document.querySelectorAll('.datetime-group').forEach(function (group) {
        group.addEventListener('click', function (e) {
            if (openingPicker) return;
            if (e.target && e.target.classList && e.target.classList.contains('picker-input')) {
                return;
            }
            var input = group.querySelector('.picker-input[data-picker-type="date"]');
            if (!input) return;
            var pickerGroup = input.dataset.pickerGroup;
            if (!pickerGroup) return;
            openingPicker = true;
            openPicker(pickerGroup, 'date');
            setTimeout(function () { openingPicker = false; }, 100);
        });
    });

    document.querySelectorAll('.picker-input[data-picker-type="date"]').forEach(function (input) {
        input.addEventListener('change', function () {
            var group = input.dataset.pickerGroup;
            if (!group) return;
            pickerState[group].date = input.value;
            if (input.value) {
                setTimeout(function () {
                    openPicker(group, 'time');
                }, 50);
            }
            updateDisplay(group);
        });
    });

    document.querySelectorAll('.picker-input[data-picker-type="time"]').forEach(function (input) {
        input.addEventListener('change', function () {
            var group = input.dataset.pickerGroup;
            if (!group) return;
            pickerState[group].time = input.value;
            updateDisplay(group);
        });
    });

    // 初始化已有值
    ['start', 'end'].forEach(function (group) {
        var dateInput = document.querySelector('.picker-input[data-picker-group="' + group + '"][data-picker-type="date"]');
        var timeInput = document.querySelector('.picker-input[data-picker-group="' + group + '"][data-picker-type="time"]');
        if (dateInput && timeInput) {
            pickerState[group].date = dateInput.value;
            pickerState[group].time = timeInput.value;
            updateDisplay(group);
        }
    });

    if (enableBatch) {
        enableBatch.addEventListener('change', function () {
            batchOptions.style.display = this.checked ? 'block' : 'none';
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var data = {};
        var inputs = form.querySelectorAll('input, select, textarea');
        for (var i = 0; i < inputs.length; i++) {
            var name = inputs[i].name;
            if (!name) continue;
            if (inputs[i].type === 'checkbox') {
                if (inputs[i].checked) {
                    data[name] = inputs[i].value;
                }
            } else {
                data[name] = inputs[i].value;
            }
        }

        if (data.enable_batch === '1') {
            var count = parseInt(data.batch_count || '0', 10);
            var suffixStr = (data.batch_suffix || '').trim();
            if (suffixStr !== '' && count > 1) {
                var suffixes = suffixStr.split(/[,|]/).map(function (s) { return s.trim(); }).filter(function (s) { return s !== ''; });
                if (suffixes.length !== count) {
                    alert('自定义后缀数量（' + suffixes.length + '）与批量活动数量（' + count + '）不一致');
                    return;
                }
            }
        }

        var url = '<?= $isEdit ? '/activity/' . $activity['act_id'] . '/update' : '/activity/store' ?>';
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                var res = { code: 1, message: '失败' };
                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                if (xhr.status === 401 || res.code === 401) {
                    if (typeof openAuthModal === 'function') openAuthModal();
                    return;
                }
                alert(res.message);
                if (res.code === 0) {
                    location.href = '<?= $isEdit ? '/activity/' . ($activity['act_id'] ?? '') : '/activity/list' ?>';
                }
            }
        };
        var body = [];
        for (var k in data) {
            if (data.hasOwnProperty(k)) {
                body.push(encodeURIComponent(k) + '=' + encodeURIComponent(data[k]));
            }
        }
        xhr.send(body.join('&'));
    });
})();
</script>

<?php endif; ?>
