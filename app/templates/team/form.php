<?php $isEdit = !empty($team); ?>

<div class="card">
    <div class="card-title"><?= $isEdit ? '修改团队' : '创建团队' ?></div>
    <form id="team-form">
        <input type="hidden" name="_token" value="<?= \App\Core\Session::csrfToken() ?>">

        <div class="form-group">
            <label>团队名称</label>
            <input type="text" name="name" placeholder="请输入团队名称" required>
        </div>
        <button type="submit" class="btn"><?= $isEdit ? '保存' : '创建' ?></button>
    </form>
</div>

<script>
document.getElementById('team-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var name = this.name.value.trim();
    if (!name) return;
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '/team/store', true);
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
            if (res.code === 0 && res.data.id) location.href = '/team/' + res.data.id;
        }
    };
    xhr.send('name=' + encodeURIComponent(name) + '&_token=' + encodeURIComponent(this._token.value));
});
</script>
