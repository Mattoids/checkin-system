<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Db;

final class ActivityDraw extends BaseModel
{
    protected static string $table = 'activity_draws';

    public static function findLatestByActivity(int $activityId, ?string $drawType = null): ?array
    {
        $where = 'activity_id = ?';
        $params = [$activityId];
        if ($drawType !== null) {
            $where .= ' AND draw_type = ?';
            $params[] = $drawType;
        }
        return self::findOne($where . ' ORDER BY id DESC', $params);
    }

    /**
     * @return array<array>
     */
    public static function findByActivity(int $activityId): array
    {
        return self::findAll('activity_id = ?', [$activityId], 'id DESC');
    }

    public static function createDraw(int $activityId, string $drawType, array $result): int
    {
        return self::create([
            'activity_id' => $activityId,
            'draw_type' => $drawType,
            'result' => json_encode($result, JSON_UNESCAPED_UNICODE),
        ]);
    }
}
