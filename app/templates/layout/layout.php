<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($title ?? '签到系统') ?></title>
    <meta name="csrf-token" content="<?= \App\Core\Session::csrfToken() ?>">
    <script>window.CHECKIN_USER = <?= !empty($user) ? 'true' : 'false' ?>;</script>
    <?php
    $cssVersion = '';
    $cssPath = __DIR__ . '/../../../public/static/css/app.css';
    if (file_exists($cssPath)) {
        $cssVersion = '?' . filemtime($cssPath);
    }
    $jsVersion = '';
    $jsPath = __DIR__ . '/../../../public/static/js/app.js';
    if (file_exists($jsPath)) {
        $jsVersion = '?' . filemtime($jsPath);
    }
    ?>
    <link rel="stylesheet" href="/static/css/app.css<?= $cssVersion ?>">
</head>
<body>
    <div class="page">
        <header class="top-bar">
            <div class="container">
                <?php if (!empty($back)): ?>
                    <a href="<?= htmlspecialchars($back) ?>" class="top-back" aria-label="返回">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5"/>
                            <path d="M12 19l-7-7 7-7"/>
                        </svg>
                    </a>
                <?php endif; ?>
                <h1 class="page-title"><?= htmlspecialchars($title ?? '') ?></h1>
            </div>
        </header>

        <main class="main">
            <div class="container">
                <?= $content ?>
            </div>
        </main>

        <?= $this->partial('partials/nav', ['nav' => $nav ?? '']) ?>
    </div>

    <script src="/static/js/app.js<?= $jsVersion ?>"></script>
</body>
</html>
