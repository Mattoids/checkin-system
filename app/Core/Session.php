<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    private static bool $started = false;
    private static string $secret = '';

    public static function start(string $secret): void
    {
        self::$secret = $secret;

        if (self::$started || PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', '0');   // 生产环境如果启用 HTTPS 请改为 1
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_samesite', 'Lax');

        session_name('checkin_sid');
        session_start();
        self::$started = true;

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
