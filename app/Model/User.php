<?php
declare(strict_types=1);

namespace App\Model;

final class User extends BaseModel
{
    protected static string $table = 'users';

    public static function findByOpenid(string $openid): ?array
    {
        return self::findOne('openid = ?', [$openid]);
    }

    public static function findByUsername(string $username): ?array
    {
        return self::findOne('username = ?', [$username]);
    }

    public static function findById(int $id): ?array
    {
        return parent::findById($id);
    }

    public static function findOrCreateWechat(array $userInfo): array
    {
        $openid = $userInfo['openid'] ?? '';
        $user = $openid ? self::findByOpenid($openid) : null;
        if ($user) {
            return $user;
        }

        $nickname = trim((string) ($userInfo['nickname'] ?? ''));
        $id = self::create([
            'openid' => $openid ?: null,
            'unionid' => $userInfo['unionid'] ?: null,
            // snsapi_base 静默授权拿不到昵称，给个默认值，用户可在「我的」里修改
            'nickname' => $nickname !== '' ? $nickname : '微信用户',
            'avatar' => $userInfo['avatar'] ?? '',
        ]);

        return self::findById($id);
    }

    /**
     * 将微信 openid 绑定到指定账号。若该 openid 已属于其他账号则拒绝。
     * 返回 ['success' => bool, 'user' => array|null, 'message' => string]
     */
    public static function bindWechat(int $userId, string $openid, string $unionid = ''): array
    {
        $openid = trim($openid);
        if ($openid === '') {
            return ['success' => false, 'user' => null, 'message' => '微信授权信息无效'];
        }

        $existing = self::findByOpenid($openid);
        if ($existing && (int) $existing['id'] !== $userId) {
            return ['success' => false, 'user' => null, 'message' => '该微信已绑定其他账号'];
        }

        $data = ['openid' => $openid];
        if ($unionid !== '') {
            $data['unionid'] = $unionid;
        }
        self::update($userId, $data);

        return ['success' => true, 'user' => self::findById($userId), 'message' => '绑定成功'];
    }

    /**
     * 匿名登录：用户名不存在则创建，存在则校验密码（如果有）。
     * 返回 ['success' => bool, 'user' => array|null, 'message' => string]
     */
    public static function anonymousLogin(string $username, ?string $password): array
    {
        $username = trim($username);
        if ($username === '' || mb_strlen($username) > 32) {
            return ['success' => false, 'user' => null, 'message' => '用户名不能为空且不超过 32 字'];
        }

        $user = self::findByUsername($username);

        if (!$user) {
            // 创建新的匿名用户
            try {
                $id = self::create([
                    'username' => $username,
                    'nickname' => $username,
                    'password_hash' => $password ? password_hash($password, PASSWORD_DEFAULT) : null,
                ]);
            } catch (\PDOException $e) {
                if (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate')) {
                    return ['success' => false, 'user' => null, 'message' => '该用户名已被占用'];
                }
                throw $e;
            }
            return ['success' => true, 'user' => self::findById($id), 'message' => '创建成功'];
        }

        // 用户存在，校验密码
        if (!empty($user['password_hash']) && !password_verify((string) $password, $user['password_hash'])) {
            return ['success' => false, 'user' => null, 'message' => '用户名或密码错误'];
        }

        return ['success' => true, 'user' => $user, 'message' => '登录成功'];
    }

    /**
     * 修改保护密码。
     */
    public static function updatePassword(int $userId, ?string $oldPassword, string $newPassword): array
    {
        $user = self::findById($userId);
        if (!$user) {
            return ['success' => false, 'message' => '用户不存在'];
        }

        if (!empty($user['password_hash']) && !password_verify((string) $oldPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => '原密码错误'];
        }

        if ($newPassword === '') {
            return ['success' => false, 'message' => '新密码不能为空'];
        }

        if (mb_strlen($newPassword) < 4) {
            return ['success' => false, 'message' => '新密码至少 4 位'];
        }

        self::update($userId, ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)]);
        return ['success' => true, 'message' => '密码修改成功'];
    }

    public static function updateNickname(int $userId, string $name): bool
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 32) {
            return false;
        }
        self::update($userId, ['nickname' => $name]);
        return true;
    }
}
