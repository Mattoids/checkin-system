<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

/**
 * 管理端账号模型。与前台 users 表完全独立，不参与用户登录/微信授权逻辑。
 */
final class Admin extends BaseModel
{
    protected static string $table = 'admins';

    public static function findByUsername(string $username): ?array
    {
        return self::findOne('username = ?', [$username]);
    }

    /**
     * 校验密码是否正确。
     */
    public static function verifyPassword(array $admin, string $password): bool
    {
        $hash = (string) ($admin['password_hash'] ?? '');
        if ($hash === '') {
            return false;
        }
        return password_verify($password, $hash);
    }

    /**
     * 修改密码：需提供原密码。返回 ['success' => bool, 'message' => string]
     */
    public static function changePassword(int $id, string $oldPassword, string $newPassword): array
    {
        if ($newPassword === '') {
            return ['success' => false, 'message' => '新密码不能为空'];
        }
        if (mb_strlen($newPassword) < 4) {
            return ['success' => false, 'message' => '新密码至少 4 位'];
        }

        $admin = self::findById($id);
        if (!$admin) {
            return ['success' => false, 'message' => '账号不存在'];
        }
        if (!self::verifyPassword($admin, $oldPassword)) {
            return ['success' => false, 'message' => '原密码不正确'];
        }

        self::update($id, ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)]);
        return ['success' => true, 'message' => '密码修改成功'];
    }

    /**
     * 记录最近一次登录时间与 IP。
     */
    public static function touchLogin(int $id, string $ip): void
    {
        if ($id <= 0) {
            return;
        }
        Db::update(
            static::$table,
            ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => mb_substr($ip, 0, 45)],
            '`id` = ?',
            [$id]
        );
    }

    /**
     * 直接设置新密码（管理员的重置流程，不需要原密码）。
     */
    public static function setPassword(int $id, string $newPassword): bool
    {
        if ($newPassword === '' || mb_strlen($newPassword) < 4) {
            return false;
        }
        return self::update($id, ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)]) > 0;
    }

    /**
     * 最近登录时间，格式化为可读字符串；为空返回 "—"。
     */
    public static function lastLoginLabel(?string $at): string
    {
        return $at ?: '—';
    }
}