<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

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

    /**
     * 删除用户及其全部关联数据（签到记录、团队关系）。
     */
    public static function deleteWithRelations(int $userId): void
    {
        Db::begin();
        try {
            Db::delete('checkins', 'user_id = ?', [$userId]);
            Db::delete('team_members', 'user_id = ?', [$userId]);
            self::delete($userId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 清空用户登录密码（置为空）。清空后该用户仅用用户名即可匿名登录。
     *
     * @return array{success: bool, message: string}
     */
    public static function clearPassword(int $userId): array
    {
        $user = self::findById($userId);
        if (!$user) {
            return ['success' => false, 'message' => '用户不存在'];
        }
        self::update($userId, ['password_hash' => null]);
        return ['success' => true, 'message' => '登录密码已清空'];
    }

    /**
     * 合并用户：将多个源账号的数据（签到记录、团队归属、创建的活动 / 团队）
     * 全部转移到一个保留账号，随后删除源账号。
     *
     * 冲突处理（保留账号优先）：
     * - 签到记录：若保留账号已有同一（活动 + 日期）的签到，则丢弃源账号的该条。
     * - 团队成员：若保留账号已是该团队成员，则丢弃源账号的该条成员关系。
     *
     * 注意：openid / unionid / 密码等身份凭据保留在各自账号上，不会转移；
     * 被合并账号删除后其 username 唯一键随之释放。
     *
     * @param int   $targetId  保留账号 ID
     * @param int[] $sourceIds 被合并的账号 ID 列表
     * @return array{success: bool, message: string, merged: int, moved_checkins: int, moved_memberships: int}
     */
    public static function mergeInto(int $targetId, array $sourceIds): array
    {
        $targetId = (int) $targetId;
        $sourceIds = array_values(array_unique(array_map('intval', $sourceIds)));
        $sourceIds = array_values(array_filter($sourceIds, static fn (int $id): bool => $id > 0 && $id !== $targetId));

        if ($targetId <= 0) {
            return self::mergeResult(false, '保留账号无效');
        }
        if (empty($sourceIds)) {
            return self::mergeResult(false, '请至少选择一个有效被合并账号');
        }
        if (!self::findById($targetId)) {
            return self::mergeResult(false, '保留账号不存在');
        }

        $movedCheckins = 0;
        $movedMemberships = 0;
        $mergedCount = 0;

        Db::begin();
        try {
            foreach ($sourceIds as $sid) {
                if (!self::findById($sid)) {
                    continue;
                }

                // 1) 丢弃源账号中与保留账号重复的签到（同活动 + 同日期），保留账号优先
                Db::query(
                    'DELETE c FROM `checkins` c
                     INNER JOIN `checkins` t
                        ON t.`user_id` = ? AND t.`activity_id` = c.`activity_id` AND t.`checkin_date` = c.`checkin_date`
                     WHERE c.`user_id` = ?',
                    [$targetId, $sid]
                );

                // 2) 将源账号剩余签到全部迁移到保留账号
                $movedCheckins += self::countUserCheckins($sid);
                Db::query('UPDATE `checkins` SET `user_id` = ? WHERE `user_id` = ?', [$targetId, $sid]);

                // 3) 丢弃源账号中与保留账号重复的团队关系（同团队），保留账号优先
                Db::query(
                    'DELETE tm FROM `team_members` tm
                     INNER JOIN `team_members` t
                        ON t.`user_id` = ? AND t.`team_id` = tm.`team_id`
                     WHERE tm.`user_id` = ?',
                    [$targetId, $sid]
                );

                // 4) 将源账号剩余成员关系全部迁移到保留账号
                $movedMemberships += self::countUserTeamMemberships($sid);
                Db::query('UPDATE `team_members` SET `user_id` = ? WHERE `user_id` = ?', [$targetId, $sid]);

                // 5) 转移源账号创建的活动 / 团队
                Db::query('UPDATE `activities` SET `creator_id` = ? WHERE `creator_id` = ?', [$targetId, $sid]);
                Db::query('UPDATE `teams` SET `creator_id` = ? WHERE `creator_id` = ?', [$targetId, $sid]);

                // 6) 删除源账号（其密码 / openid 等身份字段随账号一并清除）
                Db::query('DELETE FROM `users` WHERE `id` = ?', [$sid]);

                $mergedCount++;
            }

            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            return self::mergeResult(false, '合并失败：' . $e->getMessage());
        }

        return self::mergeResult(true, '合并成功', $movedCheckins, $movedMemberships, $mergedCount);
    }

    /**
     * 统计某用户的签到记录数。
     */
    private static function countUserCheckins(int $userId): int
    {
        $row = Db::fetch('SELECT COUNT(*) AS cnt FROM `checkins` WHERE `user_id` = ?', [$userId]);
        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * 统计某用户的团队成员关系数。
     */
    private static function countUserTeamMemberships(int $userId): int
    {
        $row = Db::fetch('SELECT COUNT(*) AS cnt FROM `team_members` WHERE `user_id` = ?', [$userId]);
        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * 统一构造合并结果返回数组。
     *
     * @return array{success: bool, message: string, merged: int, moved_checkins: int, moved_memberships: int}
     */
    private static function mergeResult(bool $success, string $message, int $movedCheckins = 0, int $movedMemberships = 0, int $merged = 0): array
    {
        return [
            'success' => $success,
            'message' => $message,
            'merged' => $merged,
            'moved_checkins' => $movedCheckins,
            'moved_memberships' => $movedMemberships,
        ];
    }
}
