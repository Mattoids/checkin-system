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
        setTimeout(function () {
            el.style.display = 'none';
        }, 2000);
    }

    function openAuthPopup(url, name) {
        var w = 600, h = 600;
        var left = (window.screen.width - w) / 2;
        var top = (window.screen.height - h) / 2;
        window.open(url, name, 'width=' + w + ',height=' + h + ',left=' + left + ',top=' + top + ',toolbar=no,menubar=no,scrollbars=yes,resizable=yes');
    }

    function openWechatPopup(backUrl) {
        openAuthPopup('/auth/login?popup=1&back=' + encodeURIComponent(backUrl || location.href), 'checkin_login');
    }

    function openBindPopup() {
        openAuthPopup('/auth/wechat/bind?popup=1&back=' + encodeURIComponent('/me'), 'checkin_bind');
    }

    function getCsrfToken() {
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        return tokenMeta ? tokenMeta.getAttribute('content') : '';
    }

    function post(url, data, onSuccess) {
        data._token = getCsrfToken();

        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                var res = { code: 1, message: '请求失败' };
                try { res = JSON.parse(xhr.responseText); } catch (e) {}

                if (xhr.status === 401 || res.code === 401) {
                    openAuthModal();
                    return;
                }

                if (res.code === 0) {
                    if (onSuccess) onSuccess(res);
                    else toast(res.message || '成功');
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

    function saveLocalUsername(username) {
        try { localStorage.setItem('checkin_username', username); } catch (e) {}
    }

    function getLocalUsername() {
        try { return localStorage.getItem('checkin_username') || ''; } catch (e) { return ''; }
    }

    function createAuthModal() {
        var existing = document.getElementById('checkin-auth-modal');
        if (existing) return existing;

        var div = document.createElement('div');
        div.id = 'checkin-auth-modal';
        div.innerHTML =
            '<div class="modal-overlay">' +
                '<div class="modal-content">' +
                    '<div class="modal-title">绑定用户名</div>' +
                    '<p class="modal-tip">匿名使用系统需要绑定用户名，密码可选</p>' +
                    '<div class="form-group">' +
                        '<input type="text" name="modal_username" placeholder="用户名" maxlength="32" required>' +
                    '</div>' +
                    '<div class="form-group">' +
                        '<input type="password" name="modal_password" placeholder="保护密码（可选）">' +
                    '</div>' +
                    '<button type="button" class="btn btn-block js-anonymous-login">确定</button>' +
                    '<button type="button" class="btn secondary btn-block js-wechat-login" style="margin-top:8px;">微信一键登录</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(div);
        return div;
    }

    function openAuthModal() {
        var modal = createAuthModal();
        modal.style.display = 'block';
        var usernameInput = modal.querySelector('input[name="modal_username"]');
        var passwordInput = modal.querySelector('input[name="modal_password"]');

        var saved = getLocalUsername();
        if (saved) {
            usernameInput.value = saved;
            passwordInput.focus();
        } else {
            usernameInput.focus();
        }
    }

    window.openAuthModal = openAuthModal;

    function closeAuthModal() {
        var modal = document.getElementById('checkin-auth-modal');
        if (modal) modal.style.display = 'none';
    }

    var pendingRedirectUrl = null;

    function submitAnonymousLogin() {
        var modal = document.getElementById('checkin-auth-modal');
        var username = modal.querySelector('input[name="modal_username"]').value.trim();
        var password = modal.querySelector('input[name="modal_password"]').value;

        if (!username) {
            toast('请输入用户名');
            return;
        }

        post('/auth/anonymous/login', { username: username, password: password }, function (res) {
            saveLocalUsername(username);
            toast(res.message || '登录成功');
            closeAuthModal();
            setTimeout(function () {
                location.href = pendingRedirectUrl || location.href;
                pendingRedirectUrl = null;
            }, 500);
        });
    }

    function setCheckinStatus(btn, text) {
        var span = btn.querySelector('.checkin-btn-text');
        if (span) span.textContent = text;
        btn.classList.add('disabled');
        btn.disabled = true;
    }

    document.addEventListener('click', function (e) {
        var target = e.target;

        // 需要登录的链接/按钮
        var requireAuthEl = target.closest('[data-require-auth]');
        if (requireAuthEl) {
            if (!window.CHECKIN_USER) {
                e.preventDefault();
                pendingRedirectUrl = requireAuthEl.dataset.url || requireAuthEl.href || null;
                openAuthModal();
            }
            return;
        }

        // 匿名登录提交
        if (target.matches('.js-anonymous-login')) {
            e.preventDefault();
            submitAnonymousLogin();
            return;
        }

        // 微信登录
        if (target.matches('.js-wechat-login')) {
            e.preventDefault();
            openWechatPopup(location.href);
            return;
        }

        // 绑定微信到当前账号
        if (target.matches('.js-bind-wechat')) {
            e.preventDefault();
            openBindPopup();
            return;
        }

        // 签到按钮
        if (target.matches('.js-checkin')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (target.disabled) return;

            var visibility = target.dataset.visibility || 'signed';
            if (visibility === 'owner') {
                if (!confirm('该活动签到记录仅创建者可见，确认签到？')) return;
            }

            target.disabled = true;
            post(target.dataset.url, {}, function () {
                toast('签到成功');
                setTimeout(function () { location.reload(); }, 800);
            });
            target.disabled = false;
        }

        // 修改用户名
        if (target.matches('.js-save-name')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            var input = document.querySelector('input[name="nickname"]');
            if (!input) return;
            post('/me/name', { nickname: input.value.trim() }, function () {
                toast('修改成功');
                saveLocalUsername(input.value.trim());
            });
        }

        // 修改团队内显示名
        if (target.matches('.js-save-team-display-name')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            var container = target.closest('.card');
            var input = container ? container.querySelector('input[name="display_name"]') : null;
            if (!input) return;
            post(target.dataset.url, { display_name: input.value.trim() }, function () {
                toast('团队显示名已保存');
            });
        }

        // 修改团队备注
        if (target.matches('.js-save-team-remark')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            var container = target.closest('.card');
            var input = container ? container.querySelector('input[name="team_remark"]') : null;
            if (!input) return;
            post(target.dataset.url, { team_remark: input.value.trim() }, function () {
                toast('团队备注已保存');
            });
        }

        // 移除成员
        if (target.matches('.js-kick-member')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (!confirm('确定移除该成员？')) return;
            post(target.dataset.url, { user_id: target.dataset.userId }, function () {
                toast('已移除');
                setTimeout(function () { location.reload(); }, 600);
            });
        }

        // 转让创建者
        if (target.matches('.js-transfer-owner')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (!confirm('转让后你将不再是创建者，确认继续？')) return;
            post(target.dataset.url, { user_id: target.dataset.userId }, function () {
                toast('转让成功');
                setTimeout(function () { location.reload(); }, 600);
            });
        }

        // 设为管理员
        if (target.matches('.js-set-admin')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (!confirm('确定将该成员设为管理员？')) return;
            post(target.dataset.url, { user_id: target.dataset.userId }, function () {
                toast('已设为管理员');
                setTimeout(function () { location.href = location.pathname + '?t=' + Date.now(); }, 600);
            });
        }

        // 取消管理员
        if (target.matches('.js-unset-admin')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (!confirm('确定取消该成员的管理员权限？')) return;
            post(target.dataset.url, { user_id: target.dataset.userId }, function () {
                toast('已取消管理员权限');
                setTimeout(function () { location.href = location.pathname + '?t=' + Date.now(); }, 600);
            });
        }

        // 退出团队
        if (target.matches('.js-leave-team')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (!confirm('确定退出该团队？')) return;
            post(target.dataset.url, {}, function () {
                toast('已退出团队');
                setTimeout(function () { location.href = '/team/list'; }, 600);
            });
        }

        // 修改密码
        if (target.matches('.js-save-password')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            var form = target.closest('form');
            if (!form) return;
            var username = form.querySelector('input[name="username"]').value;
            var oldPassword = form.querySelector('input[name="old_password"]').value;
            var newPassword = form.querySelector('input[name="new_password"]').value;
            post('/me/password', { username: username, old_password: oldPassword, new_password: newPassword }, function () {
                toast('密码修改成功');
                form.reset();
                var usernameInput = form.querySelector('input[name="username"]');
                if (usernameInput) usernameInput.value = username;
            });
        }

        // 设为默认
        if (target.matches('.js-set-default')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            var title = target.dataset.title || '该活动';
            var current = target.dataset.currentDefault || '无';
            if (current !== '无') {
                var msg = '确定将【' + title + '】设为默认活动吗？\n当前默认活动：【' + current + '】';
                if (!confirm(msg)) return;
            }
            post(target.dataset.url, {}, function () {
                toast('已设为默认');
                setTimeout(function () { location.reload(); }, 600);
            });
        }

        // 删除活动
        if (target.matches('.js-delete-activity')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            if (!confirm('确定删除？')) return;
            post(target.dataset.url, {}, function () {
                toast('删除成功');
                setTimeout(function () { location.href = '/activity/list'; }, 600);
            });
        }

        // 合并活动
        if (target.matches('.js-merge-activity')) {
            e.preventDefault();
            if (!window.CHECKIN_USER) {
                openAuthModal();
                return;
            }
            var form = target.closest('form');
            var sourceId = form.source_id.value;
            if (!sourceId) return;
            if (!confirm('合并后不可撤销，确认继续？')) return;
            post(form.dataset.url, { source_id: sourceId, _token: form._token.value }, function () {
                toast('合并成功');
                setTimeout(function () { location.href = form.dataset.url.replace('/merge', ''); }, 600);
            });
        }
    });

    // 页面 URL 参数提示
    var params = new URLSearchParams(location.search);
    if (params.has('success')) toast('签到成功');
    if (params.has('error')) toast(decodeURIComponent(params.get('error')));

    // 需要登录的页面（如从邀请链接进入）自动打开登录弹窗
    if (params.get('auth_required') === '1' && !window.CHECKIN_USER) {
        pendingRedirectUrl = params.get('back') || null;
        openAuthModal();
    }

    // 下拉刷新：仅内容区域跟随手指下移，顶部标题栏和底部导航保持固定
    (function () {
        var main = document.querySelector('.main');
        if (!main) return;

        var indicator = document.createElement('div');
        indicator.className = 'pull-indicator';
        indicator.textContent = '下拉刷新';
        document.body.insertBefore(indicator, document.body.firstChild);

        var indicatorHeight = indicator.offsetHeight || 40;
        var startY = 0;
        var pulling = false;
        var threshold = 80;
        var maxPull = 90;

        function setPullY(y) {
            main.style.transform = 'translateY(' + y + 'px)';
            indicator.style.transform = 'translateY(' + (y - indicatorHeight) + 'px)';
        }

        function resetStyles() {
            main.style.transition = '';
            indicator.style.transition = '';
            main.style.transform = '';
            indicator.style.transform = '';
        }

        main.addEventListener('touchstart', function (e) {
            if (main.scrollTop <= 5) {
                startY = e.touches[0].clientY;
            }
        }, { passive: true });

        main.addEventListener('touchmove', function (e) {
            if (!startY) return;
            var delta = e.touches[0].clientY - startY;
            if (delta > 0 && main.scrollTop <= 5) {
                pulling = true;
                var pullY = Math.min(delta / 2, maxPull);

                main.style.transition = 'none';
                indicator.style.transition = 'none';
                setPullY(pullY);

                if (delta > threshold) {
                    indicator.classList.add('active');
                    indicator.textContent = '松开刷新';
                } else {
                    indicator.classList.remove('active');
                    indicator.textContent = '下拉刷新';
                }
            }
        }, { passive: true });

        function reset() {
            startY = 0;
            pulling = false;
            indicator.classList.remove('active', 'loading');
            indicator.textContent = '下拉刷新';
            resetStyles();
        }

        main.addEventListener('touchend', function () {
            if (pulling && indicator.classList.contains('active')) {
                indicator.classList.add('loading');
                indicator.innerHTML = '<span class="pull-spinner"></span>加载中...';
                resetStyles();
                var snapY = 50;
                main.style.transform = 'translateY(' + snapY + 'px)';
                indicator.style.transform = 'translateY(' + (snapY - indicatorHeight) + 'px)';
                location.reload();
            } else {
                reset();
            }
        });

        main.addEventListener('touchcancel', reset);
    })();
})();
