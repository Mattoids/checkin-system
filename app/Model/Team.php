<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

final class Team extends BaseModel
{
    protected static string $table = 'teams';

    public static function findByCode(string $code): ?array
    {
        return self::findOne('team_code = ?', [$code]);
    }

    /**
     * 获取用户创建或加入的团队
     * @return array<array>
     */
    public static function findByUserId(int $userId): array
    {
        return Db::fetchAll(
            "SELECT t.*, tm.role, tm.display_name, tm.team_remark, " .
            "COALESCE(tm.team_remark, t.name) AS show_name " .
            "FROM `teams` t " .
            "INNER JOIN `team_members` tm ON tm.team_id = t.id " .
            "WHERE tm.user_id = ? ORDER BY t.id DESC",
            [$userId]
        );
    }
}
