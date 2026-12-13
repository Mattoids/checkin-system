<?php
declare(strict_types=1);

namespace App\Service;

use App\Core\Session;
use App\Model\User;

/**
 * 长期登录（记住我）。
 *
 * 会话 cookie 一旦失效（浏览器重启、session 被回收等），凭本服务的长期令牌
 * 自动恢复登录，避免用户频繁重新授权。数据库只保存令牌的 SHA-256 哈希，
 * cookie 中保存 "userId.随机令牌"，服务端用 hash_equals 校验。
 */
final class RememberService
{
    private const COOKIE = 'checkin_remember';
    private const SEPARATOR = '.';

    /** 登录成功后签发令牌并写入长期 cookie */
    public static function issue(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        User::update($userId, ['remember_token_hash' => self::hash($token)]);
        self::writeCookie($userId, $token);
    }

    /**
     * 每次请求调用：
     * - 会话仍有效时，仅续期 cookie（不写库）；
     * - 会话失效但令牌有效时，恢复登录并轮换令牌；
     * - 令牌无效时清除 cookie。
     */
    public static function restore(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        $raw = $_COOKIE[self::COOKIE] ?? '';
        if ($raw === '') {
            return;
        }

        $parsed = self::parseCookie($raw);
        if ($parsed === null) {
            self::clearCookie();
            return;
        }
        [$uid, $token] = $parsed;

        $sessionUid = (int) Session::get('user_id', 0);
        if ($sessionUid > 0) {
            // 已登录：令牌属于当前用户则仅续期，否则按当前登录用户重新签发
            $user = User::findById($sessionUid);
            if (!$user) {
                self::clear();
                return;
            }
            if ($sessionUid !== $uid) {
                self::issue($sessionUid);
            } else {
                self::writeCookie($uid, $token);
            }
            return;
        }

        // 未登录：校验长期令牌并恢复登录
        $user = User::findById($uid);
        if (!$user || empty($user['remember_token_hash'])
            || !hash_equals($user['remember_token_hash'], self::hash($token))) {
            self::clearCookie();
            return;
        }

        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user', $user);
        // 恢复即轮换令牌，防止旧令牌被重放
        self::issue((int) $user['id']);
    }

    /** 退出登录：清除数据库令牌与 cookie */
    public static function clear(?int $userId = null): void
    {
        if ($userId && $userId > 0) {
            User::update($userId, ['remember_token_hash' => null]);
        }
        self::clearCookie();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @return array{0:int, 1:string}|null */
    private static function parseCookie(string $raw): ?array
    {
        $pos = strrpos($raw, self::SEPARATOR);
        if ($pos === false) {
            return null;
        }
        $uid = substr($raw, 0, $pos);
        $token = substr($raw, $pos + 1);
        if (!ctype_digit($uid) || (int) $uid <= 0 || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return [(int) $uid, $token];
    }

    private static function writeCookie(int $userId, string $token): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        $value = $userId . self::SEPARATOR . $token;
        $params = [
            'expires' => time() + self::lifetime(),
            'path' => '/',
            'secure' => self::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        setcookie(self::COOKIE, $value, $params);
        $_COOKIE[self::COOKIE] = $value;
    }

    private static function clearCookie(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        setcookie(self::COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => self::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::COOKIE]);
    }

    private static function https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    /** 与 session 共用同一登录态时长配置 */
    private static function lifetime(): int
    {
        global $config;
        return (int) ($config['app']['session_lifetime'] ?? 31536000);
    }
}
