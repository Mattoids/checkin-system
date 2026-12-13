<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Model\Activity;
use App\Model\Team;
use App\Model\TeamMember;
use App\Service\ExcelExport;

final class TeamController extends BaseController
{
    public function list(Request $request): void
    {
        $user = $this->currentUser();
        $teams = $user ? Team::findByUserId((int) $user['id']) : [];

        $html = $this->view($request)->render('team/list', [
            'title' => '我的团队',
            'user' => $user,
            'teams' => $teams,
            'nav' => 'me',
            'back' => '/me',
        ]);
        Response::html($html);
    }

    public function create(Request $request): void
    {
        $user = $this->currentUser();
        $html = $this->view($request)->render('team/form', [
            'title' => '创建团队',
            'user' => $user,
            'nav' => 'me',
            'back' => '/team/list',
        ]);
        Response::html($html);
    }

    public function store(Request $request): void
    {
        $user = $this->requireAuthAction($request);
        $name = trim($request->post('name', ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->jsonError('团队名称不能为空且不超过 100 字');
        }

        $code = $this->generateCode();
        $teamId = Team::create([
            'team_code' => $code,
            'name' => $name,
            'creator_id' => $user['id'],
        ]);

        TeamMember::addMember($teamId, (int) $user['id'], 'owner');

        if ($request->isAjax()) {
            $this->jsonSuccess(['id' => $teamId], '创建成功');
        }
        Response::redirect('/team/' . $teamId);
    }

    public function show(Request $request, array $params): void
    {
        $user = $this->currentUser();
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            Response::error('团队不存在', 404);
        }

        $isMember = $user ? TeamMember::isMember((int) $team['id'], (int) $user['id']) : false;
        $members = $isMember ? TeamMember::findMembersByTeamId((int) $team['id']) : [];
        $activities = $isMember ? Activity::findByTeamId((int) $team['id']) : [];

        $myMember = null;
        if ($user && $isMember) {
            foreach ($members as $member) {
                if ((int) $member['user_id'] === (int) $user['id']) {
                    $myMember = $member;
                    break;
                }
            }
        }

        $isOwner = $user && TeamMember::isOwner((int) $team['id'], (int) $user['id']);
        $canManage = $user && TeamMember::canManage((int) $team['id'], (int) $user['id']);

        $html = $this->view($request)->render('team/show', [
            'title' => $team['name'],
            'user' => $user,
            'team' => $team,
            'members' => $members,
            'myMember' => $myMember,
            'activities' => $activities,
            'inviteUrl' => $this->inviteUrl($team['team_code']),
            'isMember' => $isMember,
            'isOwner' => $isOwner,
            'canManage' => $canManage,
            'nav' => 'me',
            'back' => '/team/list',
        ]);
        Response::html($html);
    }

    public function join(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $code = $params['code'] ?? '';
        $team = Team::findByCode($code);

        if (!$team) {
            Response::error('邀请链接无效', 404);
        }

        TeamMember::addMember((int) $team['id'], (int) $user['id'], 'member', $user['nickname'] ?: null);
        Response::redirect('/team/' . $team['id']);
    }

    public function invite(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if (!TeamMember::isMember((int) $team['id'], (int) $user['id'])) {
            $this->jsonError('无权操作');
        }

        $this->jsonSuccess(['url' => $this->inviteUrl($team['team_code'])]);
    }

    public function updateDisplayName(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if (!TeamMember::isMember((int) $team['id'], (int) $user['id'])) {
            $this->jsonError('你不是团队成员');
        }

        $name = trim($request->post('display_name', ''));
        if ($name === '' || mb_strlen($name) > 64) {
            $this->jsonError('显示名不能为空且不超过 64 字');
        }

        TeamMember::updateDisplayName((int) $team['id'], (int) $user['id'], $name);
        $this->jsonSuccess(['display_name' => $name], '修改成功');
    }

    public function updateTeamRemark(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if (!TeamMember::isMember((int) $team['id'], (int) $user['id'])) {
            $this->jsonError('你不是团队成员');
        }

        $remark = trim($request->post('team_remark', ''));
        if (mb_strlen($remark) > 100) {
            $this->jsonError('备注不超过 100 字');
        }

        TeamMember::updateTeamRemark((int) $team['id'], (int) $user['id'], $remark);
        $this->jsonSuccess(['team_remark' => $remark], '备注已保存');
    }

    public function kick(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }

        $managerRole = TeamMember::getRole((int) $team['id'], (int) $user['id']);
        if ($managerRole !== 'owner' && $managerRole !== 'admin') {
            $this->jsonError('无权移除成员');
        }

        $targetUserId = (int) $request->post('user_id', 0);
        if ($targetUserId === (int) $user['id']) {
            $this->jsonError('不能移除自己');
        }

        $targetRole = TeamMember::getRole((int) $team['id'], $targetUserId);
        if ($targetRole === 'owner') {
            $this->jsonError('不能移除创建者');
        }
        if ($managerRole === 'admin' && $targetRole === 'admin') {
            $this->jsonError('管理员不能移除其他管理员');
        }

        Db::delete('team_members', 'team_id = ? AND user_id = ?', [$team['id'], $targetUserId]);
        $this->jsonSuccess([], '已移除成员');
    }

    public function transfer(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if ((int) $team['creator_id'] !== (int) $user['id']) {
            $this->jsonError('只有创建者可以转让团队');
        }

        $targetUserId = (int) $request->post('user_id', 0);
        if ($targetUserId === (int) $user['id']) {
            $this->jsonError('不能转让给自己');
        }
        if (!TeamMember::isMember((int) $team['id'], $targetUserId)) {
            $this->jsonError('该用户不是团队成员');
        }

        Db::begin();
        try {
            Team::update((int) $team['id'], ['creator_id' => $targetUserId]);
            Db::update(
                'team_members',
                ['role' => 'owner'],
                'team_id = ? AND user_id = ?',
                [$team['id'], $targetUserId]
            );
            Db::update(
                'team_members',
                ['role' => 'member'],
                'team_id = ? AND user_id = ?',
                [$team['id'], $user['id']]
            );
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            $this->jsonError('转让失败');
        }

        $this->jsonSuccess([], '团队转让成功');
    }

    public function setAdmin(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if (!TeamMember::isOwner((int) $team['id'], (int) $user['id'])) {
            $this->jsonError('只有创建者可以设置管理员');
        }

        $targetUserId = (int) $request->post('user_id', 0);
        if ($targetUserId === (int) $user['id']) {
            $this->jsonError('不能将自己设为自己的管理员');
        }
        if (TeamMember::getRole((int) $team['id'], $targetUserId) !== 'member') {
            $this->jsonError('只能将普通成员设为管理员');
        }

        if (!TeamMember::setRole((int) $team['id'], $targetUserId, 'admin')) {
            $this->jsonError('设置管理员失败，请检查数据库角色字段是否包含 admin');
        }
        $this->jsonSuccess([], '已设为管理员');
    }

    public function unsetAdmin(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if (!TeamMember::isOwner((int) $team['id'], (int) $user['id'])) {
            $this->jsonError('只有创建者可以取消管理员');
        }

        $targetUserId = (int) $request->post('user_id', 0);
        if (TeamMember::getRole((int) $team['id'], $targetUserId) !== 'admin') {
            $this->jsonError('该用户不是管理员');
        }

        if (!TeamMember::setRole((int) $team['id'], $targetUserId, 'member')) {
            $this->jsonError('取消管理员失败');
        }
        $this->jsonSuccess([], '已取消管理员权限');
    }

    public function leave(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            $this->jsonError('团队不存在');
        }
        if ((int) $team['creator_id'] === (int) $user['id']) {
            $this->jsonError('创建者需先转让团队才能退出');
        }
        if (!TeamMember::isMember((int) $team['id'], (int) $user['id'])) {
            $this->jsonError('你不是团队成员');
        }

        TeamMember::removeMember((int) $team['id'], (int) $user['id']);
        $this->jsonSuccess([], '已退出团队');
    }

    public function activities(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            Response::error('团队不存在', 404);
        }
        if (!TeamMember::canManage((int) $team['id'], (int) $user['id'])) {
            Response::error('无权操作', 403);
        }

        $activities = Activity::findByTeamId((int) $team['id']);
        $currentDefaultTitle = '';
        foreach ($activities as $a) {
            if (!empty($a['is_default'])) {
                $currentDefaultTitle = $a['title'];
                break;
            }
        }

        $html = $this->view($request)->render('team/activities', [
            'title' => $team['name'] . ' - 活动管理',
            'user' => $user,
            'team' => $team,
            'activities' => $activities,
            'currentDefaultTitle' => $currentDefaultTitle,
            'nav' => 'me',
            'back' => '/team/' . $team['id'],
        ]);
        Response::html($html);
    }

    public function dashboard(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            Response::error('团队不存在', 404);
        }
        if (!TeamMember::canManage((int) $team['id'], (int) $user['id'])) {
            Response::error('无权操作', 403);
        }

        $startDate = $this->validateDate($request->get('start_date', ''));
        $endDate = $this->validateDate($request->get('end_date', ''));
        $activityName = trim((string) $request->get('activity_name', ''));
        [$startDate, $endDate] = $this->resolveDateRange($startDate, $endDate, $activityName);

        $members = TeamMember::findMembersByTeamId((int) $team['id']);
        $activities = $this->filterActivitiesByName(
            Activity::findByTeamIdAndDateRange((int) $team['id'], $startDate, $endDate),
            $activityName
        );
        $activityIds = array_map('intval', array_column($activities, 'id'));
        $counts = $this->teamCheckinCounts((int) $team['id'], $startDate, $endDate, $activityIds);

        $memberTotal = [];
        foreach ($members as $member) {
            $memberTotal[(int) $member['user_id']] = 0;
        }
        $activityTotal = [];
        foreach ($activities as $activity) {
            $activityTotal[(int) $activity['id']] = 0;
        }
        foreach ($counts as $userId => $activityCounts) {
            foreach ($activityCounts as $activityId => $cnt) {
                $memberTotal[$userId] += $cnt;
                $activityTotal[$activityId] += $cnt;
            }
        }

        $html = $this->view($request)->render('team/dashboard', [
            'title' => $team['name'] . ' - 数据看板',
            'user' => $user,
            'team' => $team,
            'members' => $members,
            'activities' => $activities,
            'counts' => $counts,
            'memberTotal' => $memberTotal,
            'activityTotal' => $activityTotal,
            'totalCheckins' => array_sum($memberTotal),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'activityName' => $activityName,
            'nav' => 'me',
            'back' => '/team/' . $team['id'],
        ]);
        Response::html($html);
    }

    public function export(Request $request, array $params): void
    {
        $user = $this->requireAuthAction($request);
        $team = Team::findById((int) ($params['id'] ?? 0));
        if (!$team) {
            Response::error('团队不存在', 404);
        }
        if (!TeamMember::canManage((int) $team['id'], (int) $user['id'])) {
            Response::error('无权操作', 403);
        }

        $startDate = $this->validateDate($request->get('start_date', ''));
        $endDate = $this->validateDate($request->get('end_date', ''));
        $activityName = trim((string) $request->get('activity_name', ''));
        [$startDate, $endDate] = $this->resolveDateRange($startDate, $endDate, $activityName);

        $members = TeamMember::findMembersByTeamId((int) $team['id']);
        $activities = $this->filterActivitiesByName(
            Activity::findByTeamIdAndDateRange((int) $team['id'], $startDate, $endDate),
            $activityName
        );
        $activityIds = array_map('intval', array_column($activities, 'id'));
        $counts = $this->teamCheckinCounts((int) $team['id'], $startDate, $endDate, $activityIds);

        $memberTotal = [];
        foreach ($members as $member) {
            $memberTotal[(int) $member['user_id']] = 0;
        }
        $activityTotal = [];
        foreach ($activities as $activity) {
            $activityTotal[(int) $activity['id']] = 0;
        }
        foreach ($counts as $userId => $activityCounts) {
            foreach ($activityCounts as $activityId => $cnt) {
                $memberTotal[$userId] += $cnt;
                $activityTotal[$activityId] += $cnt;
            }
        }

        $headers = ['成员', '角色'];
        foreach ($activities as $activity) {
            $headers[] = $activity['title'];
        }
        $headers[] = '合计';

        $data = [];
        foreach ($members as $member) {
            $row = [
                $member['team_nickname'] ?: '未命名用户',
                match ($member['role']) {
                    'owner' => '创建者',
                    'admin' => '管理员',
                    default => '成员',
                },
            ];
            foreach ($activities as $activity) {
                $row[] = $counts[(int) $member['user_id']][(int) $activity['id']] ?? 0;
            }
            $row[] = $memberTotal[(int) $member['user_id']] ?? 0;
            $data[] = $row;
        }

        $totalRow = ['活动合计', '-'];
        foreach ($activities as $activity) {
            $totalRow[] = $activityTotal[(int) $activity['id']] ?? 0;
        }
        $totalRow[] = array_sum($memberTotal);
        $data[] = $totalRow;

        ExcelExport::download(
            'checkin_records_' . $team['id'] . '.xls',
            '签到记录',
            $headers,
            $data
        );
    }

    private function validateDate(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        return '';
    }

    /**
     * 当起止日期任一为空时，默认返回“今天”往前推一个月的范围。
     * @return array{0: string, 1: string}
     */
    private function defaultDateRange(string $startDate, string $endDate): array
    {
        if ($startDate === '' || $endDate === '') {
            $end = date('Y-m-d');
            $start = date('Y-m-d', strtotime('-1 month'));
            return [$start, $end];
        }
        return [$startDate, $endDate];
    }

    /**
     * 看板/导出共用的日期范围解析，与管理端规则一致：
     * 任一日期为空时——若填写了活动名称，则清空日期按名称跨全部时间搜索；否则默认近一个月。
     * @return array{0: string, 1: string}
     */
    private function resolveDateRange(string $startDate, string $endDate, string $activityName): array
    {
        if ($startDate === '' || $endDate === '') {
            if ($activityName === '') {
                return $this->defaultDateRange($startDate, $endDate);
            }
            return ['', ''];
        }
        return [$startDate, $endDate];
    }

    /**
     * 按活动名称模糊过滤（不区分大小写），与管理端看板规则一致。
     * @param array<array> $activities
     * @return array<array>
     */
    private function filterActivitiesByName(array $activities, string $activityName): array
    {
        if ($activityName === '') {
            return $activities;
        }
        return array_values(array_filter($activities, function (array $activity) use ($activityName): bool {
            return mb_stripos((string) ($activity['title'] ?? ''), $activityName) !== false;
        }));
    }

    /**
     * @return array{0: string, 1: array}
     */
    private function checkinDateWhere(int $teamId, string $startDate, string $endDate): array
    {
        $where = 'c.team_id = ?';
        $params = [$teamId];
        if ($startDate !== '') {
            $where .= ' AND c.checkin_date >= ?';
            $params[] = $startDate;
        }
        if ($endDate !== '') {
            $where .= ' AND c.checkin_date <= ?';
            $params[] = $endDate;
        }
        return [$where, $params];
    }

    private function teamCheckinCounts(int $teamId, string $startDate, string $endDate, array $activityIds = []): array
    {
        [$where, $params] = $this->checkinDateWhere($teamId, $startDate, $endDate);
        $where = str_replace('c.team_id', 'team_id', $where);
        $where = str_replace('c.checkin_date', 'checkin_date', $where);

        if (!empty($activityIds)) {
            $placeholders = implode(',', array_fill(0, count($activityIds), '?'));
            $where .= " AND activity_id IN ({$placeholders})";
            $params = array_merge($params, $activityIds);
        }

        $rows = Db::fetchAll(
            "SELECT user_id, activity_id, COUNT(*) AS cnt FROM `checkins` WHERE {$where} GROUP BY user_id, activity_id",
            $params
        );

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['user_id']][(int) $row['activity_id']] = (int) $row['cnt'];
        }
        return $result;
    }

    private function generateCode(): string
    {
        $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $max = strlen($chars) - 1;
        do {
            $code = '';
            for ($i = 0; $i < 16; $i++) {
                $code .= $chars[random_int(0, $max)];
            }
        } while (Team::findByCode($code));
        return $code;
    }

    private function inviteUrl(string $code): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . '/team/join/' . $code;
    }
}
