<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

require APP_ROOT . '/app/Core/Session.php';
require APP_ROOT . '/app/Core/Cache.php';
require APP_ROOT . '/app/Core/Db.php';
require APP_ROOT . '/app/Core/Request.php';
require APP_ROOT . '/app/Core/Response.php';
require APP_ROOT . '/app/Core/View.php';
require APP_ROOT . '/app/Core/Router.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = APP_ROOT . '/app/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $value = trim($value, '"\'');

        if ($key === '') {
            continue;
        }

        $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }
}

function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    return $value !== false ? $value : $default;
}

function envBool(string $key, bool $default = false): bool
{
    $value = env($key);
    if ($value === null) {
        return $default;
    }
    $bool = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
    return $bool ?? $default;
}

/**
 * 生成管理端 URL：配置 ADMIN_ENTRY 时自动拼接安全入口前缀。
 * 所有管理端链接、表单 action、重定向地址均应通过此函数生成，确保携带入口前缀。
 * 示例：admin_url('/admin/login') => /{ADMIN_ENTRY}/admin/login（未配置入口时为 /admin/login）
 */
function admin_url(string $path = ''): string
{
    $entry = trim((string) env('ADMIN_ENTRY', ''));
    $suffix = $path === '' ? '' : '/' . ltrim($path, '/');
    if ($entry === '') {
        return $suffix !== '' ? $suffix : '/admin';
    }
    return '/' . trim($entry, '/') . $suffix;
}

loadEnv(APP_ROOT . '/.env');

$config = [
    'app' => [
        'name' => env('APP_NAME', '签到系统'),
        'env' => env('APP_ENV', 'dev'),
        'base_url' => env('APP_BASE_URL', '/'),
        'timezone' => env('APP_TIMEZONE', 'Asia/Shanghai'),
        'secret' => env('APP_SECRET', 'ChangeThisSecretInProduction'),
        // 登录态保留时长（秒），默认 1 年；session 与「记住我」令牌共用
        'session_lifetime' => (int) env('SESSION_LIFETIME', 31536000),
    ],
    'db' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', 3306),
        'name' => env('DB_NAME', 'checkin_system'),
        'user' => env('DB_USER', 'root'),
        'pass' => env('DB_PASS', 'root'),
        'charset' => env('DB_CHARSET', 'utf8mb4'),
    ],
    'redis' => [
        'enabled' => envBool('REDIS_ENABLED', false),
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'port' => (int) env('REDIS_PORT', 6379),
        'pass' => env('REDIS_PASS') ?: null,
        'db' => (int) env('REDIS_DB', 0),
        'prefix' => env('REDIS_PREFIX', 'checkin:'),
    ],
    'wechat' => [
        'app_id' => env('WECHAT_APP_ID', ''),
        'app_secret' => env('WECHAT_APP_SECRET', ''),
        'callback' => env('WECHAT_CALLBACK', '/auth/wechat/callback'),
    ],
    'activity' => [
        'id_length' => (int) env('ACTIVITY_ID_LENGTH', 16),
    ],
];

date_default_timezone_set($config['app']['timezone']);

App\Core\Session::start($config['app']['secret'], $config['app']['session_lifetime']);
App\Core\Cache::init($config['redis']);
App\Core\Db::init($config['db']);

// 会话失效时，凭「记住我」长期令牌自动恢复登录（需在 DB 初始化之后）
App\Service\RememberService::restore();
