<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Model\Activity;
use App\Model\ActivityDraw;
use App\Model\Checkin;
use App\Model\Team;
use App\Model\TeamMember;
use App\Service\ActivityService;

final class ActivityController extends BaseController
{
    private ActivityService $activityService;

    public function __construct()
    {
        $this->activityService = new ActivityService();
    }

    public function list(Request $request): void
    {
        $user = $this->currentUser();
        $activities = $user ? Activity::findByCreator((int) $user['id']) : [];

        $html = $this->view($request)->render('activity/list', [
            'title' => '我的活动',
            'user' => $user,
            'activities' => $activities,
            'nav' => 'me',
            'back' => '/me',
        ]);
        Response::html($html);
    }

    public function create(Request $request): void
    {
        $user = $this->currentUser();
        $teams = $user ? Team::findByUserId((int) $user['id']) : [];
        $defaultTeamId = $request->get('team_id', '');
        if ($defaultTeamId !== '' && $user && !TeamMember::isMember((int) $defaultTeamId, (int) $user['id'])) {
            $defaultTeamId = '';
        }

        $html = $this->view($request)->render('activity/form', [
            'title' => '创建活动',
            'user' => $user,
            'teams' => $teams,
            'activity' => null,
            'defaultTeamId' => $defaultTeamId,
            'nav' => 'me',
            'back' => '/activity/list',
        ]);
        Response::html($html);
    }

    public function store(Request $request): void
    {
        $user = $this->requireAuthAction($request);
        $validation = $this->activityService->validate($request->all());

        if (!$validation['valid']) {
            if ($request->isAjax()) {
                $this->jsonError(implode('；', $validation['errors']));
            }
            Response::error(implode('；', $validation['errors']));
        }

        $data = $validation['data'];
        $data['creator_id'] = $user['id'];

        if ($data['team_id']) {
            if (!TeamMember::isMember($data['team_id'], (int) $user['id'])) {
                $this->jsonError('无权在该团队创建活动');
            }
        }

        $batchCount = max(1, (int) $request->post('batch_count', 1));
        if ($request->post('enable_batch') !== '1') {
            $batchCount = 1;
        }
        if ($batchCount > 1) {
            $autoDefault = (int) $request->post('batch_auto_default', 0) === 1;

            $batchSuffixes = [];
            $suffixStr = trim($request->post('batch_suffix', ''));
            if ($suffixStr !== '') {
                $batchSuffixes = array_values(array_filter(
                    array_map('trim', preg_split('/[,|]/', $suffixStr)),
                    fn (string $s): bool => $s !== ''
                ));
                if (count($batchSuffixes) !== $batchCount) {
                    $this->jsonError('自定义后缀数量与批量活动数量不一致');
                }
            }

            $result = $this->activityService->batchCreate($data, $batchCount, $autoDefault, $batchSuffixes);

            if (!$result['success']) {
                if ($request->isAjax()) {
                    $this->jsonError($result['message']);
                }
                Response::error($result['message']);
            }

            if ($request->isAjax()) {
                $this->jsonSuccess(['act_ids' => $result['act_ids']], $result['message']);
            }
            Response::redirect('/activity/list');
        }

        $data['act_id'] = $this->activityService->generateActId();
        Activity::create($data);

        if ($request->isAjax()) {
            $this->jsonSuccess(['act_id' => $data['act_id']], '创建成功');
        }
        Response::redirect('/activity/list');
    }

    public function show(Request $request, array $params): void
    {
        $user = $this->currentUser();
        $activity = $this->findActivityOrFail($params['id'] ?? '');
        $checkins = Checkin::findByActivity((int) $activity['id']);
        $isMember = $user && $activity['team_id']
            ? TeamMember::isMember((int) $activity['team_id'], (int) $user['id'])
            : true;
        $isCreator = $user && (int) $activity['creator_id'] === (int) $user['id'];
        $isTeamManager = false;
        if ($user && $activity['team_id']) {
            $isTeamManager = TeamMember::canManage((int) $activity['team_id'], (int) $user['id']);
        }
        $isManager = $isCreator || $isTeamManager;
        $hasCheckedIn = $user ? Checkin::hasCheckedIn((int) $activity['id'], (int) $user['id']) : false;
        $todayCheckedIn = $user ? Checkin::hasCheckedInToday((int) $activity['id'], (int) $user['id']) : false;
        $isExpired = Activity::isExpired($activity);

        $canCheckIn = $isMember && !$isExpired;
        if ($canCheckIn) {
            if ($activity['checkin_mode'] === 'once' && $hasCheckedIn) {
                $canCheckIn = false;
            }
            if ($activity['checkin_mode'] === 'daily' && $todayCheckedIn) {
                $canCheckIn = false;
            }
        }

        $canViewCheckins = $isManager;
        if (!$canViewCheckins) {
            $visibility = $activity['visibility'] ?? 'signed';
            if ($visibility === 'signed') {
                $canViewCheckins = (bool) $hasCheckedIn;
            }
        }

        $activities = $activity['team_id']
            ? Activity::findByTeamId((int) $activity['team_id'])
            : [];
        $currentDefaultTitle = '';
        foreach ($activities as $a) {
            if (!empty($a['is_default'])) {
                $currentDefaultTitle = $a['title'];
                break;
            }
        }

        $latestUserDraw = ActivityDraw::findLatestByActivity((int) $activity['id'], 'user');
        $latestNumberDraw = ActivityDraw::findLatestByActivity((int) $activity['id'], 'number');

        $nav = $request->get('nav', 'me');
        if (!in_array($nav, ['statistics', 'me'], true)) {
            $nav = 'me';
        }
        $back = $nav === 'statistics' ? '/statistics' : '/activity/list';

        $html = $this->view($request)->render('activity/show', [
            'title' => $activity['title'],
            'user' => $user,
            'activity' => $activity,
            'checkins' => $checkins,
            'isMember' => $isMember,
            'isCreator' => $isManager,
            'canViewCheckins' => $canViewCheckins,
            'canCheckIn' => $canCheckIn,
            'currentDefaultTitle' => $currentDefaultTitle,
            'shareUrl' => $this->activityUrl($activity['act_id']),
            'latestUserDraw' => $latestUserDraw,
            'latestNumberDraw' => $latestNumberDraw,
            'nav' => $nav,
            'back' => $back,
        ]);
        Response::html($html);
    }

    public function edit(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);
        $teams = Team::findByUserId((int) $user['id']);

        $html = $this->view($request)->render('activity/form', [
            'title' => '修改活动',
            'user' => $user,
            'teams' => $teams,
            'activity' => $activity,
            'canManage' => $this->canManageActivity($activity, $user),
            'nav' => 'me',
            'back' => '/activity/' . $activity['act_id'],
        ]);
        Response::html($html);
    }

    public function update(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);
        $validation = $this->activityService->validate($request->all(), true);

        if (!$validation['valid']) {
            if ($request->isAjax()) {
                $this->jsonError(implode('；', $validation['errors']));
            }
            Response::error(implode('；', $validation['errors']));
        }

        $data = $validation['data'];

        // 全网活动不允许设为默认
        if ($data['team_id'] === null) {
            $data['is_default'] = 0;
        }

        Activity::update((int) $activity['id'], $data);

        if ($request->isAjax()) {
            $this->jsonSuccess([], '修改成功');
        }
        Response::redirect('/activity/' . $activity['act_id']);
    }

    public function delete(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);

        Db::begin();
        try {
            Db::delete('checkins', 'activity_id = ?', [$activity['id']]);
            Activity::delete((int) $activity['id']);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            $this->jsonError('删除失败');
        }

        if ($request->isAjax()) {
            $this->jsonSuccess([], '删除成功');
        }
        Response::redirect('/activity/list');
    }

    public function setDefault(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);

        if ($activity['team_id'] === null) {
            $this->jsonError('全网活动不能设为默认');
        }

        if (!TeamMember::isMember((int) $activity['team_id'], (int) $user['id'])) {
            $this->jsonError('无权设置');
        }

        Activity::setDefault((int) $activity['id'], (int) $activity['team_id']);
        $this->jsonSuccess([], '已设为默认');
    }

    public function mergeForm(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $target = $this->findManagedActivity($params['id'] ?? '', $user);

        if ($target['team_id']) {
            $activities = Activity::findByTeamId((int) $target['team_id']);
        } else {
            $activities = Activity::findAll('team_id IS NULL AND creator_id = ?', [$user['id']]);
        }

        $html = $this->view($request)->render('activity/merge', [
            'title' => '合并活动',
            'user' => $user,
            'target' => $target,
            'activities' => $activities,
            'nav' => 'me',
            'back' => '/activity/' . $target['act_id'],
        ]);
        Response::html($html);
    }

    public function merge(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $target = $this->findManagedActivity($params['id'] ?? '', $user);
        $sourceId = (int) $request->post('source_id', 0);

        $source = Activity::findById($sourceId);
        if (!$source) {
            $this->jsonError('源活动不存在');
        }

        // 只能合并同团队/同全网且可管理的活动
        if (!$this->canManageActivity($source, $user)) {
            $this->jsonError('只能合并自己或本团队创建者权限内的活动');
        }

        $result = $this->activityService->merge($sourceId, (int) $target['id']);
        if ($request->isAjax()) {
            if ($result['success']) {
                $this->jsonSuccess([], $result['message']);
            }
            $this->jsonError($result['message']);
        }
        Response::redirect('/activity/' . $target['act_id']);
    }

    public function drawForm(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);

        $checkins = Checkin::findByActivity((int) $activity['id']);
        $checkinUsers = [];
        foreach ($checkins as $checkin) {
            $userId = (int) $checkin['user_id'];
            if (!isset($checkinUsers[$userId])) {
                $checkinUsers[$userId] = [
                    'user_id' => $userId,
                    'nickname' => $checkin['nickname'] ?: '用户' . $userId,
                ];
            }
        }
        $checkinUsers = array_values($checkinUsers);

        $html = $this->view($request)->render('activity/draw', [
            'title' => $activity['title'] . ' - 抽奖',
            'user' => $user,
            'activity' => $activity,
            'checkinUsers' => $checkinUsers,
            'nav' => 'me',
            'back' => '/activity/' . $activity['act_id'],
        ]);
        Response::html($html);
    }

    public function draw(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);

        $checkins = Checkin::findByActivity((int) $activity['id']);
        $participants = [];
        foreach ($checkins as $checkin) {
            $userId = (int) $checkin['user_id'];
            if (!isset($participants[$userId])) {
                $participants[$userId] = [
                    'user_id' => $userId,
                    'nickname' => $checkin['nickname'] ?: '用户' . $userId,
                ];
            }
        }
        $participants = array_values($participants);

        if (empty($participants)) {
            $this->jsonError('暂无可抽奖用户，请先让用户签到');
        }

        $count = (int) $request->post('count', 1);
        if ($count < 1) {
            $count = 1;
        }
        if ($count > count($participants)) {
            $count = count($participants);
        }

        $keys = array_rand($participants, $count);
        if (!is_array($keys)) {
            $keys = [$keys];
        }
        $winners = [];
        foreach ($keys as $key) {
            $winners[] = $participants[$key];
        }
        shuffle($winners);

        ActivityDraw::createDraw((int) $activity['id'], 'user', ['winners' => $winners]);

        $this->jsonSuccess(['winners' => $winners], '抽奖完成');
    }

    public function drawNumber(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $activity = $this->findManagedActivity($params['id'] ?? '', $user);

        $start = (int) $request->post('start', 1);
        $end = (int) $request->post('end', 20);
        $count = (int) $request->post('count', 1);

        if ($end < $start) {
            $this->jsonError('结束数字不能小于起始数字');
        }
        if ($count < 1 || $count > 100) {
            $this->jsonError('中奖人数应在 1-100 之间');
        }

        $range = range($start, $end);
        if (count($range) < $count) {
            $this->jsonError('可选数字数量不足');
        }

        shuffle($range);
        $numbers = array_slice($range, 0, $count);
        sort($numbers);

        $remarks = [];
        $remarkStr = trim($request->post('remarks', ''));
        if ($remarkStr !== '') {
            $remarks = array_values(array_filter(
                array_map('trim', preg_split('/[,|]/', $remarkStr)),
                fn (string $s): bool => $s !== ''
            ));
        }

        $result = [];
        foreach ($numbers as $index => $number) {
            $result[] = [
                'number' => $number,
                'remark' => $remarks[$index] ?? '',
            ];
        }

        ActivityDraw::createDraw((int) $activity['id'], 'number', ['numbers' => $result]);
        $this->jsonSuccess(['numbers' => $result], '抽奖完成');
    }

    private function findActivityOrFail(string $actId): array
    {
        $activity = Activity::findByActId($actId);
        if (!$activity) {
            Response::error('活动不存在', 404);
        }
        return $activity;
    }

    private function canManageActivity(array $activity, array $user): bool
    {
        if ((int) $activity['creator_id'] === (int) $user['id']) {
            return true;
        }
        if ($activity['team_id'] !== null) {
            if (TeamMember::canManage((int) $activity['team_id'], (int) $user['id'])) {
                return true;
            }
        }
        return false;
    }

    private function findManagedActivity(string $actId, array $user): array
    {
        $activity = $this->findActivityOrFail($actId);
        if (!$this->canManageActivity($activity, $user)) {
            Response::error('无权操作', 403);
        }
        return $activity;
    }

    private function activityUrl(string $actId): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . '/checkin/' . $actId;
    }
}
