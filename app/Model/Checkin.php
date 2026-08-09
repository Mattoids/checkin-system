<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

final class Checkin extends BaseModel
{
    protected static string $table = 'checkins';

    public static function hasCheckedInToday(int $activityId, int $userId): bool
    {
        return self::exists(
            'activity_id = ? AND user_id = ? AND checkin_date = ?',
            [$activityId, $userId, date('Y-m-d')]
        );
    }

    public static function hasCheckedIn(int $activityId, int $userId): bool
    {
        return self::exists('activity_id = ? AND user_id = ?', [$activityId, $userId]);
    }

    public static function countByActivity(int $activityId): int
    {
        $row = Db::fetch(
            'SELECT COUNT(*) AS cnt FROM `checkins` WHERE activity_id = ?',
            [$activityId]
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public static function countByUserAndActivity(int $userId, int $activityId): int
    {
        $row = Db::fetch(
            'SELECT COUNT(*) AS cnt FROM `checkins` WHERE user_id = ? AND activity_id = ?',
            [$userId, $activityId]
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public static function checkIn(int $activityId, int $userId, ?int $teamId): void
    {
        self::create([
            'activity_id' => $activityId,
            'user_id' => $userId,
            'team_id' => $teamId,
            'checkin_date' => date('Y-m-d'),
        ]);
    }

    /**
     * @return array<array>
     */
    public static function findByActivity(int $activityId): array
    {
        return Db::fetchAll(
            "SELECT c.*, COALESCE(tm.display_name, u.nickname, '') AS nickname " .
            "FROM `checkins` c " .
            "INNER JOIN `users` u ON u.id = c.user_id " .
            "LEFT JOIN `team_members` tm ON tm.team_id = c.team_id AND tm.user_id = c.user_id " .
            "WHERE c.activity_id = ? ORDER BY c.checkin_at DESC",
            [$activityId]
        );
    }

    /**
     * @return array<array>
     */
    public static function findByUser(int $userId): array
    {
        return Db::fetchAll(
            "SELECT c.*, a.title AS activity_title FROM `checkins` c " .
            "INNER JOIN `activities` a ON a.id = c.activity_id " .
            "WHERE c.user_id = ? ORDER BY c.checkin_at DESC",
            [$userId]
        );
    }

    /**
     * 合并源活动的签到记录到目标活动，并按用户去重保留最早一条。
     */
    public static function merge(int $sourceActivityId, int $targetActivityId, ?int $teamId): void
    {
        // 1. 查出源活动中所有已签到用户
        $rows = Db::fetchAll(
            "SELECT * FROM `checkins` WHERE activity_id = ? ORDER BY checkin_at ASC",
            [$sourceActivityId]
        );

        // 2. 目标活动中已存在的用户
        $existing = Db::fetchAll(
            "SELECT user_id FROM `checkins` WHERE activity_id = ?",
            [$targetActivityId]
        );
        $existingUserIds = array_column($existing, 'user_id');

        // 3. 仅插入目标活动不存在的用户（保留最早一条）
        $insertedUserIds = [];
        foreach ($rows as $row) {
            $userId = (int) $row['user_id'];
            if (in_array($userId, $existingUserIds, true) || in_array($userId, $insertedUserIds, true)) {
                continue;
            }
            $insertedUserIds[] = $userId;
            self::create([
                'activity_id' => $targetActivityId,
                'user_id' => $userId,
                'team_id' => $teamId,
                'checkin_date' => $row['checkin_date'],
                'checkin_at' => $row['checkin_at'],
            ]);
        }
    }
}
