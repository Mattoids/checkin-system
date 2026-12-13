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

    /**
     * 签发令牌并写入长期 cookie。
     *
     * $reuseValidCookie=true 用于显式登录：客户端已持有属于该用户、且与库内哈希匹配的
     * 有效令牌时直接复用——只续期 cookie，不写库、hash 保持不变，实现
     * 「同一客户端一键登录始终绑定同一份令牌」。
     * 会话自动恢复（restore）保持默认的 false，强制轮换令牌以防重放。
     */
    public static function issue(int $userId, bool $reuseValidCookie = false): void
    {
        if ($reuseValidCookie) {
            $raw = $_COOKIE[self::COOKIE] ?? '';
            if ($raw !== '') {
                $parsed = self::parseCookie($raw);
                if ($parsed !== null && $parsed[0] === $userId) {
                    $user = User::findById($userId);
                    if ($user && !empty($user['remember_token_hash'])
                        && hash_equals($user['remember_token_hash'], self::hash($parsed[1]))) {
                        // 令牌有效且属于当前用户：仅续期 cookie，hash 保持稳定
                        self::writeCookie($userId, $parsed[1]);
                        return;
                    }
                }
            }
        }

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

        // 已登录优先：不依赖 remember cookie，历史账号即便没有 cookie 也能补签
        $sessionUid = (int) Session::get('user_id', 0);
        if ($sessionUid > 0) {
            self::maintainLoggedIn($sessionUid);
            return;
        }

        // 未登录：凭长期令牌恢复登录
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

    /**
     * 已登录时维护长期令牌：
     * - 历史账号已登录但 hash 为空，自动补签（自愈，使其获得长期免登录能力）；
     * - hash 已存在且 cookie 属于当前用户，仅续期、保持 hash 稳定；
     * - 无有效 cookie 或属于其他用户，按当前登录用户重新签发。
     */
    private static function maintainLoggedIn(int $sessionUid): void
    {
        $user = User::findById($sessionUid);
        if (!$user) {
            self::clear();
            return;
        }

        if (empty($user['remember_token_hash'])) {
            // 自愈：老账号已登录但从未签发过令牌
            self::issue($sessionUid);
            return;
        }

        $raw = $_COOKIE[self::COOKIE] ?? '';
        $parsed = $raw !== '' ? self::parseCookie($raw) : null;
        if ($parsed !== null && $parsed[0] === $sessionUid) {
            // 同设备复用：令牌属于当前用户，仅续期 cookie
            self::writeCookie($sessionUid, $parsed[1]);
        } else {
            // 无有效 cookie 或换号，重新签发
            self::issue($sessionUid);
        }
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
