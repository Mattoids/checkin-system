<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;
use App\Model\Team;

final class TeamMember extends BaseModel
{
    protected static string $table = 'team_members';

    public static function findMember(int $teamId, int $userId): ?array
    {
        return self::findOne('team_id = ? AND user_id = ?', [$teamId, $userId]);
    }

    public static function getRole(int $teamId, int $userId): string
    {
        $member = self::findMember($teamId, $userId);
        $role = $member ? trim((string) $member['role']) : '';
        if ($role === '' || !in_array($role, ['owner', 'admin', 'member'], true)) {
            return 'member';
        }
        return $role;
    }

    public static function isMember(int $teamId, int $userId): bool
    {
        return self::exists('team_id = ? AND user_id = ?', [$teamId, $userId]);
    }

    public static function isOwner(int $teamId, int $userId): bool
    {
        if (self::getRole($teamId, $userId) === 'owner') {
            return true;
        }
        $team = Team::findById($teamId);
        return $team !== null && (int) $team['creator_id'] === $userId;
    }

    public static function isAdmin(int $teamId, int $userId): bool
    {
        $role = trim(self::getRole($teamId, $userId));
        return $role === 'owner' || $role === 'admin';
    }

    public static function canManage(int $teamId, int $userId): bool
    {
        return self::isAdmin($teamId, $userId);
    }

    public static function addMember(int $teamId, int $userId, string $role = 'member', ?string $displayName = null): void
    {
        if (self::isMember($teamId, $userId)) {
            return;
        }
        self::create([
            'team_id' => $teamId,
            'user_id' => $userId,
            'display_name' => $displayName,
            'role' => $role,
        ]);
    }

    public static function removeMember(int $teamId, int $userId): void
    {
        Db::delete(static::$table, 'team_id = ? AND user_id = ?', [$teamId, $userId]);
    }

    public static function setRole(int $teamId, int $userId, string $role): bool
    {
        if (!in_array($role, ['owner', 'admin', 'member'], true)) {
            return false;
        }
        return Db::update(
            static::$table,
            ['role' => $role],
            'team_id = ? AND user_id = ?',
            [$teamId, $userId]
        ) > 0;
    }

    public static function updateDisplayName(int $teamId, int $userId, string $displayName): bool
    {
        $displayName = trim($displayName);
        if ($displayName === '' || mb_strlen($displayName) > 64) {
            return false;
        }
        return Db::update(
            static::$table,
            ['display_name' => $displayName],
            'team_id = ? AND user_id = ?',
            [$teamId, $userId]
        ) > 0;
    }

    public static function updateTeamRemark(int $teamId, int $userId, string $remark): bool
    {
        $remark = trim($remark);
        if ($remark === '') {
            return Db::update(
                static::$table,
                ['team_remark' => null],
                'team_id = ? AND user_id = ?',
                [$teamId, $userId]
            ) > 0;
        }
        if (mb_strlen($remark) > 100) {
            return false;
        }
        return Db::update(
            static::$table,
            ['team_remark' => $remark],
            'team_id = ? AND user_id = ?',
            [$teamId, $userId]
        ) > 0;
    }

    /**
     * @return array<array>
     */
    public static function findMembersByTeamId(int $teamId): array
    {
        $members = Db::fetchAll(
            "SELECT tm.*, u.nickname, u.avatar, " .
            "COALESCE(tm.display_name, u.nickname, '') AS team_nickname " .
            "FROM `team_members` tm " .
            "INNER JOIN `users` u ON u.id = tm.user_id " .
            "WHERE tm.team_id = ? ORDER BY tm.joined_at ASC",
            [$teamId]
        );

        foreach ($members as $key => $member) {
            $role = trim((string) ($member['role'] ?? ''));
            if ($role === '' || !in_array($role, ['owner', 'admin', 'member'], true)) {
                $role = 'member';
            }
            $members[$key]['role'] = $role;
        }

        return $members;
    }
}
