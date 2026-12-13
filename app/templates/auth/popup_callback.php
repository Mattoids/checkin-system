<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? '登录成功') ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; text-align: center; padding: 40px 20px; color: #333; }
        .icon { width: 48px; height: 48px; background: #07c160; border-radius: 50%; margin: 0 auto 16px; }
        p { color: #666; }
    </style>
</head>
<body>
    <div class="icon"></div>
    <p><?= htmlspecialchars($title ?? '登录成功') ?>，正在关闭窗口…</p>

    <script>
        (function () {
            if (window.opener) {
                try {
                    window.opener.location.reload();
                } catch (e) {}
            }
            setTimeout(function () {
                window.close();
            }, 500);
        })();
    </script>
</body>
</html>
