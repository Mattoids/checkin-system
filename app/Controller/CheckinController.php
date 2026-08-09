<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Model\Activity;
use App\Model\Checkin;
use App\Model\TeamMember;
use App\Service\CheckinService;

final class CheckinController extends BaseController
{
    private CheckinService $checkinService;

    public function __construct()
    {
        $this->checkinService = new CheckinService();
    }

    public function index(Request $request): void
    {
        $user = $this->currentUser();
        $activity = null;
        $teamId = null;

        if ($user) {
            // 查找用户默认活动：优先团队默认活动
            $teams = TeamMember::findAll('user_id = ?', [$user['id']]);
            foreach ($teams as $member) {
                $activity = Activity::findDefaultForTeam((int) $member['team_id']);
                if ($activity) {
                    $teamId = (int) $member['team_id'];
                    break;
                }
            }
        }

        // 如果没有默认活动，展示第一个可见的活动
        if (!$activity) {
            $visible = Activity::findVisibleForUser($user ? (int) $user['id'] : 0);
            foreach ($visible as $item) {
                if (Activity::isActive($item)) {
                    $activity = $item;
                    break;
                }
            }
        }

        if ($activity) {
            Response::redirect('/checkin/' . $activity['act_id']);
        }

        $html = $this->view($request)->render('checkin/empty', [
            'title' => '签到',
            'user' => $user,
            'nav' => 'checkin',
        ]);
        Response::html($html);
    }

    public function show(Request $request, array $params): void
    {
        $user = $this->currentUser();
        $actId = $params['id'] ?? '';
        $activity = Activity::findByActId($actId);

        if (!$activity) {
            Response::error('活动不存在', 404);
        }

        $canAccess = $this->canAccessActivity($user, $activity);
        $checkedIn = false;
        $todayCheckedIn = false;

        if ($user) {
            $checkedIn = Checkin::hasCheckedIn((int) $activity['id'], (int) $user['id']);
            $todayCheckedIn = Checkin::hasCheckedInToday((int) $activity['id'], (int) $user['id']);
        }

        $html = $this->view($request)->render('checkin/show', [
            'title' => $activity['title'],
            'user' => $user,
            'activity' => $activity,
            'canAccess' => $canAccess,
            'checkedIn' => $checkedIn,
            'todayCheckedIn' => $todayCheckedIn,
            'isExpired' => Activity::isExpired($activity),
            'nav' => 'checkin',
        ]);
        Response::html($html);
    }

    public function store(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $actId = $params['id'] ?? '';
        $activity = Activity::findByActId($actId);

        if (!$activity) {
            $this->jsonError('活动不存在');
        }

        if (!$this->canAccessActivity($user, $activity)) {
            $this->jsonError('无权访问该活动');
        }

        $result = $this->checkinService->checkIn($user, $activity);

        if ($request->isAjax()) {
            if ($result['success']) {
                $this->jsonSuccess([], $result['message']);
            }
            $this->jsonError($result['message']);
        }

        if ($result['success']) {
            Response::redirect('/checkin/' . $actId . '?success=1');
        }
        Response::redirect('/checkin/' . $actId . '?error=' . urlencode($result['message']));
    }

    public function statistics(Request $request): void
    {
        $user = $this->currentUser();
        $activities = [];

        if ($user) {
            $activities = Activity::findVisibleForUser((int) $user['id']);
            foreach ($activities as $k => $activity) {
                $activities[$k]['total'] = Checkin::countByActivity((int) $activity['id']);
                $activities[$k]['my_total'] = Checkin::countByUserAndActivity((int) $user['id'], (int) $activity['id']);
            }
            usort($activities, function (array $a, array $b): int {
                return ($b['created_at'] ?? '') <=> ($a['created_at'] ?? '');
            });
        }

        $html = $this->view($request)->render('checkin/statistics', [
            'title' => '统计',
            'user' => $user,
            'activities' => $activities,
            'nav' => 'statistics',
        ]);
        Response::html($html);
    }

    private function canAccessActivity(?array $user, array $activity): bool
    {
        if ($activity['team_id'] === null) {
            return true;
        }
        if (!$user) {
            return false;
        }
        return TeamMember::isMember((int) $activity['team_id'], (int) $user['id']);
    }
}
