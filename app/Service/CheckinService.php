<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Activity;
use App\Model\Checkin;
use App\Model\TeamMember;

final class CheckinService
{
    /**
     * 执行签到，返回 ['success' => bool, 'message' => string]
     */
    public function checkIn(array $user, array $activity): array
    {
        $userId = (int) $user['id'];
        $activityId = (int) $activity['id'];
        $teamId = $activity['team_id'] ? (int) $activity['team_id'] : null;

        if (Activity::isExpired($activity)) {
            return ['success' => false, 'message' => '活动未开始或已结束'];
        }

        if ($teamId !== null && !TeamMember::isMember($teamId, $userId)) {
            return ['success' => false, 'message' => '你不是该团队成员，无法签到'];
        }

        // 已签到判断
        if ($activity['checkin_mode'] === 'once') {
            if (Checkin::hasCheckedIn($activityId, $userId)) {
                return ['success' => false, 'message' => '你已经签到过了'];
            }
        } else {
            if (Checkin::hasCheckedInToday($activityId, $userId)) {
                return ['success' => false, 'message' => '今天已经签到过了'];
            }
        }

        // 次数限制
        if ($activity['checkin_times'] > 0) {
            $count = Checkin::countByUserAndActivity($userId, $activityId);
            if ($count >= $activity['checkin_times']) {
                return ['success' => false, 'message' => '签到次数已达上限'];
            }
        }

        Checkin::checkIn($activityId, $userId, $teamId);

        return ['success' => true, 'message' => '签到成功'];
    }
}
