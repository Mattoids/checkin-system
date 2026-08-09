<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

final class Activity extends BaseModel
{
    protected static string $table = 'activities';

    public static function findByActId(string $actId): ?array
    {
        return self::findOne('act_id = ?', [$actId]);
    }

    /**
     * 查找团队的默认活动；支持批量创建活动的自动切换。
     */
    public static function findDefaultForTeam(int $teamId): ?array
    {
        $activity = self::findOne('team_id = ? AND is_default = 1', [$teamId]);
        if (!$activity) {
            return null;
        }

        $now = date('Y-m-d H:i:s');

        // 批量活动：当前默认已结束时自动切换到下一个
        if (!empty($activity['batch_id']) && !empty($activity['end_time']) && $activity['end_time'] < $now) {
            $next = Db::fetch(
                "SELECT * FROM `activities` " .
                "WHERE team_id = ? AND batch_id = ? AND batch_order > ? " .
                "AND start_time <= ? AND end_time >= ? " .
                "ORDER BY batch_order ASC LIMIT 1",
                [$teamId, $activity['batch_id'], $activity['batch_order'], $now, $now]
            );

            if ($next) {
                self::update((int) $activity['id'], ['is_default' => 0]);
                self::update((int) $next['id'], ['is_default' => 1]);
                return $next;
            }
        }

        if (!empty($activity['end_time']) && $activity['end_time'] < $now) {
            self::update((int) $activity['id'], ['is_default' => 0]);
            return null;
        }

        return $activity;
    }

    public static function isExpired(array $activity): bool
    {
        $now = date('Y-m-d H:i:s');
        if (!empty($activity['end_time']) && $activity['end_time'] < $now) {
            return true;
        }
        if (!empty($activity['start_time']) && $activity['start_time'] > $now) {
            return true;
        }
        return false;
    }

    public static function isActive(array $activity): bool
    {
        return !self::isExpired($activity);
    }

    /**
     * 获取用户可以看到的活动列表（全网 + 已加入团队）
     * @return array<array>
     */
    public static function findVisibleForUser(int $userId): array
    {
        return Db::fetchAll(
            "SELECT a.*, t.name AS team_name FROM `activities` a " .
            "LEFT JOIN `team_members` tm ON tm.team_id = a.team_id AND tm.user_id = ? " .
            "LEFT JOIN `teams` t ON t.id = a.team_id " .
            "WHERE a.team_id IS NULL OR tm.user_id IS NOT NULL " .
            "ORDER BY a.is_default DESC, a.id DESC",
            [$userId]
        );
    }

    /**
     * 获取我创建的活动
     * @return array<array>
     */
    public static function findByCreator(int $userId): array
    {
        return self::findAll('creator_id = ?', [$userId], 'id DESC');
    }

    /**
     * 获取团队活动
     * @return array<array>
     */
    public static function findByTeamId(int $teamId): array
    {
        return self::findAll('team_id = ?', [$teamId], 'is_default DESC, id DESC');
    }

    /**
     * 按活动开始时间范围获取团队活动
     * @return array<array>
     */
    public static function findByTeamIdAndDateRange(int $teamId, string $startDate, string $endDate): array
    {
        $where = 'team_id = ?';
        $params = [$teamId];
        if ($startDate !== '') {
            $where .= ' AND start_time >= ?';
            $params[] = $startDate . ' 00:00:00';
        }
        if ($endDate !== '') {
            $where .= ' AND start_time <= ?';
            $params[] = $endDate . ' 23:59:59';
        }
        return self::findAll($where, $params, 'start_time ASC, id DESC');
    }

    public static function clearDefaultForTeam(int $teamId): void
    {
        Db::query("UPDATE `activities` SET is_default = 0 WHERE team_id = ? AND is_default = 1", [$teamId]);
    }

    public static function setDefault(int $activityId, int $teamId): void
    {
        // 手动设置默认时，清空该团队所有批量标记以停止自动切换
        Db::query("UPDATE `activities` SET batch_id = NULL, batch_order = 0 WHERE team_id = ?", [$teamId]);
        self::clearDefaultForTeam($teamId);
        self::update($activityId, ['is_default' => 1, 'batch_id' => null, 'batch_order' => 0]);
    }
}
