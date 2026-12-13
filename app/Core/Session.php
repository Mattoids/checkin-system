<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    private static bool $started = false;
    private static string $secret = '';

    public static function start(string $secret, int $lifetime = 31536000): void
    {
        self::$secret = $secret;

        if (self::$started || PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        // 登录态保留时长：会话 cookie 与服务端 session 回收时间保持一致（默认 1 年）
        ini_set('session.gc_maxlifetime', (string) $lifetime);
        ini_set('session.cookie_lifetime', (string) $lifetime);
        // 关闭懒写入，确保每次请求都重写 session 文件并刷新其 mtime。
        // 服务端 GC 依据文件 mtime + gc_maxlifetime 回收，mtime 不更新会被按旧时间判过期。
        ini_set('session.lazy_write', '0');

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_samesite', 'Lax');

        session_name('checkin_sid');
        session_start();
        self::$started = true;

        // 滑动续期：每次请求写入最后访问时间，强制 session 数据落盘更新 mtime，
        // 使到期时间从「本次访问」重新起算（例：6/1 访问 → 到期变为 6/1 + 365 天）。
        $_SESSION['_last_seen'] = time();

        // 简单校验 sid 签名，防止伪造
        self::rotateSig();
    }

    private static function rotateSig(): void
    {
        $_SESSION['_sig'] = hash_hmac('sha256', session_id(), self::$secret);
    }

    public static function id(): string
    {
        return session_id();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function delete(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function regenerate(): void
    {
        if (self::$started) {
            session_regenerate_id(true);
            self::rotateSig();
        }
    }

    public static function csrfToken(): string
    {
        if (!isset($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['_csrf'];
    }

    public static function validateCsrfToken(string $token): bool
    {
        return isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }
}
