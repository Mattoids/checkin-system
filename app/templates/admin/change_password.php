<?php
/**
 * 修改密码页。依赖变量：$admin（当前管理员）。
 */
$adminName = trim((string) ($admin['username'] ?? ''));
?>
<div class="page-header">
    <div>
        <h1 class="page-title">修改密码</h1>
        <p class="page-sub">更新管理后台的登录密码，修改成功后需重新登录</p>
    </div>
</div>

<div class="pw-change-wrap">
    <div class="pw-change-card">
        <div class="pw-change-head">
            <div class="pw-change-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </div>
            <div>
                <div class="pw-change-title">密码修改</div>
                <div class="pw-change-sub">当前账号：<?= htmlspecialchars($adminName !== '' ? $adminName : '—') ?></div>
            </div>
        </div>

        <form class="pw-change-form" method="post" action="<?= admin_url('/admin/change-password') ?>" autocomplete="off">
            <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

            <div class="form-group">
                <label for="old_password">原密码</label>
                <div class="pw-input-wrap">
                    <input type="password" id="old_password" name="old_password" placeholder="请输入当前登录密码" required autocomplete="current-password">
                    <button type="button" class="pw-toggle" data-target="old_password" tabindex="-1" aria-label="显示或隐藏密码">
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="new_password">新密码<span class="req">*</span></label>
                <div class="pw-input-wrap">
                    <input type="password" id="new_password" name="new_password" placeholder="至少 4 位，建议字母 + 数字组合" required autocomplete="new-password">
                    <button type="button" class="pw-toggle" data-target="new_password" tabindex="-1" aria-label="显示或隐藏密码">
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
                <div class="pw-strength" id="pw-strength" hidden>
                    <div class="pw-strength-bars"><i></i><i></i><i></i></div>
                    <span class="pw-strength-text"></span>
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">确认新密码<span class="req">*</span></label>
                <div class="pw-input-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="再次输入新密码" required autocomplete="new-password">
                    <button type="button" class="pw-toggle" data-target="confirm_password" tabindex="-1" aria-label="显示或隐藏密码">
                        <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
                <div class="pw-match" id="pw-match" hidden>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>两次输入的密码一致</span>
                </div>
            </div>

            <div class="form-actions pw-change-actions">
                <button type="submit" class="btn btn-primary btn-block">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    确认修改
                </button>
            </div>
        </form>

        <div class="pw-change-tips">
            <div class="pw-tips-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                安全提示
            </div>
            <ul>
                <li>修改成功后当前会话将失效，需使用新密码重新登录</li>
                <li>请勿使用与其他网站相同的密码，避免撞库风险</li>
                <li>建议定期更换密码，并妥善保管</li>
            </ul>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    var form = document.querySelector('.pw-change-form');
    if (!form) return;

    var oldInput = document.getElementById('old_password');
    var newInput = document.getElementById('new_password');
    var confirmInput = document.getElementById('confirm_password');
    var strengthBox = document.getElementById('pw-strength');
    var strengthText = strengthBox ? strengthBox.querySelector('.pw-strength-text') : null;
    var bars = strengthBox ? strengthBox.querySelectorAll('.pw-strength-bars i') : [];
    var matchBox = document.getElementById('pw-match');

    // ---- 密码可见性切换 ----
    form.querySelectorAll('.pw-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            if (!input) return;
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.classList.toggle('is-visible', !showing);
            input.focus();
        });
    });

    // ---- 密码强度评估（仅作前端提示，服务端仍做长度校验） ----
    function evalStrength(v) {
        var score = 0;
        if (v.length >= 8) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/\d/.test(v)) score++;
        if (/[^a-zA-Z0-9]/.test(v)) score++;
        if (v.length < 4) return 0;
        if (score <= 2) return 1;
        if (score === 3) return 2;
        return 3;
    }

    var strengthLabels = ['弱', '中等', '强'];
    var strengthColors = ['var(--danger)', 'var(--warning)', 'var(--primary)'];

    function renderStrength() {
        var v = newInput ? newInput.value : '';
        if (!strengthBox) return;
        if (v === '') {
            strengthBox.hidden = true;
            return;
        }
        strengthBox.hidden = false;
        var s = evalStrength(v);
        bars.forEach(function (bar, i) {
            bar.style.background = i < s ? strengthColors[Math.max(0, s - 1)] : 'var(--border-strong)';
        });
        if (strengthText) {
            strengthText.textContent = '强度：' + strengthLabels[Math.max(0, s - 1)];
            strengthText.style.color = strengthColors[Math.max(0, s - 1)];
        }
    }

    function renderMatch() {
        if (!matchBox || !confirmInput) return;
        if (confirmInput.value === '') {
            matchBox.hidden = true;
            return;
        }
        var ok = confirmInput.value === (newInput ? newInput.value : '');
        matchBox.hidden = false;
        matchBox.classList.toggle('is-ok', ok);
        matchBox.classList.toggle('is-bad', !ok);
    }

    if (newInput) newInput.addEventListener('input', renderStrength);
    if (confirmInput) confirmInput.addEventListener('input', renderMatch);

    // ---- 提交前校验 ----
    form.addEventListener('submit', function (e) {
        var msg = '';
        if ((newInput ? newInput.value : '') !== (confirmInput ? confirmInput.value : '')) {
            msg = '两次输入的新密码不一致';
        } else if ((newInput ? newInput.value : '').length < 4) {
            msg = '新密码至少 4 位';
        }
        if (msg) {
            e.preventDefault();
            var tip = document.createElement('div');
            tip.className = 'flash flash-error';
            tip.style.marginBottom = '16px';
            tip.textContent = msg;
            form.insertBefore(tip, form.firstChild);
            tip.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
})();
</script>