<?php $v = $this; ?>

<div class="card">
    <div class="draw-tabs">
        <button type="button" class="draw-tab" data-target="user-draw-panel">用户抽奖</button>
        <button type="button" class="draw-tab active" data-target="number-draw-panel">数字抽奖</button>
    </div>
</div>

<div id="user-draw-panel" class="draw-panel">
    <div class="card">
        <div class="card-title">用户抽奖</div>
        <p class="meta" style="margin-bottom:12px;">从 <?= count($checkinUsers) ?> 位已签到用户中抽取</p>

        <?php if (empty($checkinUsers)): ?>
            <p class="meta">暂无可抽奖用户，请先让用户签到。</p>
        <?php else: ?>
            <div class="form-group">
                <label>中奖人数</label>
                <input type="number" id="user-count" value="1" min="1" max="<?= count($checkinUsers) ?>">
            </div>

            <div id="user-draw-stage" class="draw-stage">
                <div id="user-draw-name" class="draw-name">?</div>
            </div>

            <button type="button" id="user-draw-btn" class="btn"
                    data-url="/activity/<?= $activity['act_id'] ?>/draw"
                    data-participants="<?= $v->e(json_encode($checkinUsers, JSON_UNESCAPED_UNICODE)) ?>">开始抽奖</button>
        <?php endif; ?>
    </div>
</div>

<div id="number-draw-panel" class="draw-panel active">
    <div class="card">
        <div class="card-title">数字抽奖</div>
        <p class="meta" style="margin-bottom:12px;">在指定范围内随机抽取数字</p>

        <div class="form-row">
            <div class="form-group">
                <label>起始数字</label>
                <input type="number" id="number-start" value="1" min="1">
            </div>
            <div class="form-group">
                <label>结束数字</label>
                <input type="number" id="number-end" value="20" min="1">
            </div>
        </div>
        <div class="form-group">
            <label>中奖人数</label>
            <input type="number" id="number-count" value="1" min="1" max="100">
        </div>

        <div class="form-group">
            <label>中奖备注（可选，用英文逗号或 | 分隔，最多填写中奖人数个）</label>
            <input type="text" id="number-remarks" placeholder="例如：一等奖,二等奖,三等奖">
        </div>

        <div id="number-draw-stage" class="draw-stage">
            <div id="number-draw-value" class="draw-name">?</div>
        </div>

        <button type="button" id="number-draw-btn" class="btn"
                data-url="/activity/<?= $activity['act_id'] ?>/draw/number">开始数字抽奖</button>
    </div>
</div>

<script>
(function () {
    function toast(msg) {
        var el = document.querySelector('.toast');
        if (!el) {
            el = document.createElement('div');
            el.className = 'toast';
            document.body.appendChild(el);
        }
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(function () { el.style.display = 'none'; }, 2000);
    }

    function post(url, data, onSuccess) {
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        data._token = tokenMeta ? tokenMeta.getAttribute('content') : '';

        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                var res = { code: 1, message: '请求失败' };
                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                if (xhr.status === 401 || res.code === 401) {
                    if (typeof openAuthModal === 'function') openAuthModal();
                    return;
                }
                if (res.code === 0) {
                    if (onSuccess) onSuccess(res);
                } else {
                    toast(res.message || '失败');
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
    }

    // 选项卡切换
    var tabs = document.querySelectorAll('.draw-tab');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var targetId = tab.dataset.target;
            tabs.forEach(function (t) { t.classList.remove('active'); });
            tab.classList.add('active');
            document.querySelectorAll('.draw-panel').forEach(function (panel) {
                panel.classList.toggle('active', panel.id === targetId);
            });
        });
    });

    // 用户抽奖
    var userBtn = document.getElementById('user-draw-btn');
    var userNameEl = document.getElementById('user-draw-name');
    if (userBtn) {
        var participants = JSON.parse(userBtn.dataset.participants || '[]');
        var userTimer = null;

        userBtn.addEventListener('click', function () {
            if (userTimer) return;
            if (!participants.length) return;

            var countInput = document.getElementById('user-count');
            var count = parseInt(countInput.value, 10) || 1;
            if (count < 1) count = 1;
            if (count > participants.length) count = participants.length;

            userBtn.disabled = true;
            userBtn.textContent = '抽奖中...';
            userNameEl.classList.remove('draw-winner');

            var duration = 2000;
            var interval = 80;
            var elapsed = 0;

            userTimer = setInterval(function () {
                var random = participants[Math.floor(Math.random() * participants.length)];
                userNameEl.textContent = random.nickname;
                elapsed += interval;

                if (elapsed >= duration) {
                    clearInterval(userTimer);
                    userTimer = null;
                    post(userBtn.dataset.url, { count: count }, function (res) {
                        var winners = res.data.winners;
                        userNameEl.innerHTML = winners.map(function (w) {
                            return '<div>' + w.nickname + '</div>';
                        }).join('');
                        userNameEl.classList.add('draw-winner');
                        userBtn.textContent = '再抽一次';
                        userBtn.disabled = false;
                        toast('中奖用户：' + winners.map(function (w) { return w.nickname; }).join('、'));
                    });
                }
            }, interval);
        });
    }

    // 数字抽奖
    var numberBtn = document.getElementById('number-draw-btn');
    var numberValueEl = document.getElementById('number-draw-value');

    if (numberBtn) {
        var numberTimer = null;

        numberBtn.addEventListener('click', function () {
            if (numberTimer) return;

            var start = parseInt(document.getElementById('number-start').value, 10) || 1;
            var end = parseInt(document.getElementById('number-end').value, 10) || 20;
            var count = parseInt(document.getElementById('number-count').value, 10) || 1;

            if (end < start) {
                toast('结束数字不能小于起始数字');
                return;
            }

            var remarkStr = document.getElementById('number-remarks').value.trim();
            var remarks = [];
            if (remarkStr !== '') {
                remarks = remarkStr.split(/[,|]/).map(function (s) { return s.trim(); }).filter(function (s) { return s !== ''; });
            }

            numberBtn.disabled = true;
            numberBtn.textContent = '抽奖中...';
            numberValueEl.classList.remove('draw-winner');

            var duration = 1500;
            var interval = 60;
            var elapsed = 0;

            numberTimer = setInterval(function () {
                var random = Math.floor(Math.random() * (end - start + 1)) + start;
                numberValueEl.textContent = random;
                elapsed += interval;

                if (elapsed >= duration) {
                    clearInterval(numberTimer);
                    numberTimer = null;
                    post(numberBtn.dataset.url, {
                        start: start,
                        end: end,
                        count: count,
                        remarks: remarks.join('|')
                    }, function (res) {
                        var numbers = res.data.numbers;
                        numberValueEl.textContent = numbers.map(function (n) { return n.number; }).join(', ');
                        numberValueEl.classList.add('draw-winner');
                        numberBtn.textContent = '再抽一次';
                        numberBtn.disabled = false;
                        toast('中奖数字：' + numbers.map(function (n) { return n.number; }).join(', '));
                    });
                }
            }, interval);
        });
    }
})();
</script>
