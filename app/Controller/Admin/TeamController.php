<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Model\Activity;
use App\Model\Team;
use App\Model\TeamMember;
use App\Service\ExcelExport;

/**
 * 管理端团队管理：列表 / 创建 / 编辑 / 删除 / 成员管理。
 * 管理员可跨团队管理所有团队，不受前台「仅本团队」限制。
 */
final class TeamController extends BaseController
{
    public function list(Request $request): void
    {
        $this->requireAdmin();

        $search = trim((string) $request->get('search', ''));

        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $where = 't.name LIKE ?';
            $params = ['%' . $search . '%'];
        }

        $total = (int) (Db::fetch("SELECT COUNT(*) AS cnt FROM `teams` t WHERE {$where}", $params)['cnt'] ?? 0);
        $pg = $this->pagination($total);

        $teams = Db::fetchAll(
            "SELECT t.*,
                    (SELECT COUNT(*) FROM `team_members` tm WHERE tm.team_id = t.id) AS member_count,
                    (SELECT COUNT(*) FROM `activities` a WHERE a.team_id = t.id) AS activity_count
             FROM `teams` t
             WHERE {$where}
             ORDER BY t.id DESC
             LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
            $params
        );

        Response::html($this->render($request, 'teams', [
            'pageTitle' => '团队管理',
            'activeNav' => 'teams',
            'teams' => $teams,
            'search' => $search,
            'pg' => $pg,
        ]));
    }

    public function create(Request $request): void
    {
        $this->requireAdmin();
        Response::html($this->render($request, 'team_form', [
            'pageTitle' => '创建团队',
            'activeNav' => 'teams',
            'team' => null,
        ]));
    }

    public function store(Request $request): void
    {
        $this->requireAdmin();
        $name = trim((string) $request->post('name', ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->error('团队名称不能为空且不超过 100 字', admin_url('/admin/teams/create'));
        }

        $code = $this->generateCode();
        Team::create([
            'team_code' => $code,
            'name' => $name,
            // 管理员创建团队，无对应前台用户，creator_id 置 0 作为标记
            'creator_id' => 0,
        ]);

        $this->success('团队创建成功', admin_url('/admin/teams'));
    }

    public function edit(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));

        Response::html($this->render($request, 'team_form', [
            'pageTitle' => '编辑团队',
            'activeNav' => 'teams',
            'team' => $team,
        ]));
    }

    public function update(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));
        $name = trim((string) $request->post('name', ''));
        if ($name === '' || mb_strlen($name) > 100) {
            $this->error('团队名称不能为空且不超过 100 字', admin_url('/admin/teams/' . (int) $team['id'] . '/edit'));
        }

        Team::update((int) $team['id'], ['name' => $name]);
        $this->success('团队已更新', admin_url('/admin/teams'));
    }

    public function delete(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));

        Db::begin();
        try {
            // 先删除该团队的签到与活动，再删除成员关系与团队本身
            Db::query(
                "DELETE c FROM `checkins` c INNER JOIN `activities` a ON a.id = c.activity_id WHERE a.team_id = ?",
                [$team['id']]
            );
            Db::query("DELETE FROM `activities` WHERE team_id = ?", [$team['id']]);
            Db::delete('team_members', 'team_id = ?', [$team['id']]);
            Team::delete((int) $team['id']);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            $this->error('删除失败：' . $e->getMessage(), admin_url('/admin/teams'));
            return;
        }

        $this->success('团队已删除', admin_url('/admin/teams'));
    }

    public function members(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));

        $search = trim((string) $request->get('search', ''));
        $members = TeamMember::findMembersByTeamId((int) $team['id'], $search);

        Response::html($this->render($request, 'team_members', [
            'pageTitle' => '团队成员',
            'activeNav' => 'teams',
            'team' => $team,
            'members' => $members,
            'search' => $search,
        ]));
    }

    public function removeMember(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));
        $userId = (int) $request->post('user_id', 0);
        if ($userId <= 0) {
            $this->error('参数错误', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
        }

        TeamMember::removeMember((int) $team['id'], $userId);
        $this->success('已移除成员', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
    }

    public function setRole(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));
        $userId = (int) $request->post('user_id', 0);
        $role = (string) $request->post('role', '');

        if (!in_array($role, ['owner', 'admin', 'member'], true)) {
            $this->error('角色不正确', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
        }
        if ($userId <= 0) {
            $this->error('参数错误', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
        }

        // 不能移除唯一的创建者（owner）
        if ($role !== 'owner') {
            $current = TeamMember::getRole((int) $team['id'], $userId);
            if ($current === 'owner') {
                $this->error('不能降级创建者', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
            }
        }

        if (!TeamMember::setRole((int) $team['id'], $userId, $role)) {
            $this->error('设置角色失败', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
        }
        $this->success('角色已更新', admin_url('/admin/teams/' . (int) $team['id'] . '/members'));
    }

    /**
     * 团队签到看板：参考前台 /team/{id}/dashboard 的数据结构，
     * 支持 view=board（管理端看板样式）与 view=excel（导出 Excel 同款表格样式）。
     */
    public function dashboard(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));

        $view = (string) $request->get('view', 'board');
        if (!in_array($view, ['board', 'excel'], true)) {
            $view = 'board';
        }

        Response::html($this->render($request, 'team_dashboard', array_merge(
            $this->dashboardData((int) $team['id'], $request),
            [
                'pageTitle' => '签到看板 - ' . $team['name'],
                'activeNav' => 'teams',
                'team' => $team,
                'view' => $view,
            ]
        )));
    }

    /**
     * 导出团队签到记录 Excel：与看板共用同一套筛选（日期 + 活动名称），
     * 结构与「导出样式」视图一致（成员 | 角色 | 各活动 | 合计 + 活动合计行）。
     */
    public function export(Request $request, array $params): void
    {
        $this->requireAdmin();
        $team = $this->findTeamOrFail((int) ($params['id'] ?? 0));
        $data = $this->dashboardData((int) $team['id'], $request);

        $headers = ['成员', '角色'];
        foreach ($data['activities'] as $activity) {
            $headers[] = $activity['title'];
        }
        $headers[] = '合计';

        $rows = [];
        foreach ($data['members'] as $member) {
            $row = [
                ($member['team_nickname'] ?? '') !== '' ? $member['team_nickname'] : '未命名用户',
                match ($member['role']) {
                    'owner' => '创建者',
                    'admin' => '管理员',
                    default => '成员',
                },
            ];
            foreach ($data['activities'] as $activity) {
                $row[] = $data['counts'][(int) $member['user_id']][(int) $activity['id']] ?? 0;
            }
            $row[] = $data['memberTotal'][(int) $member['user_id']] ?? 0;
            $rows[] = $row;
        }

        $totalRow = ['活动合计', '-'];
        foreach ($data['activities'] as $activity) {
            $totalRow[] = $data['activityTotal'][(int) $activity['id']] ?? 0;
        }
        $totalRow[] = $data['totalCheckins'];
        $rows[] = $totalRow;

        ExcelExport::download(
            'checkin_records_' . (int) $team['id'] . '.xls',
            '签到记录',
            $headers,
            $rows
        );
    }

    /**
     * 看板/导出共用的数据组装：日期 + 活动名称筛选、成员×活动签到矩阵、合计。
     * 日期规则：任一日期为空时，填了活动名称则清空日期跨全部时间搜索，否则默认近一个月。
     * @return array{members: array, activities: array, counts: array, memberTotal: array,
     *               activityTotal: array, totalCheckins: int, startDate: string, endDate: string,
     *               activityName: string}
     */
    private function dashboardData(int $teamId, Request $request): array
    {
        $startDate = $this->validateDate((string) $request->get('start_date', ''));
        $endDate = $this->validateDate((string) $request->get('end_date', ''));
        $activityName = trim((string) $request->get('activity_name', ''));
        if ($startDate === '' || $endDate === '') {
            if ($activityName === '') {
                // 与前台看板一致：缺省为近一个月
                $endDate = date('Y-m-d');
                $startDate = date('Y-m-d', strtotime('-1 month'));
            } else {
                // 按活动名称搜索时允许清空日期，表示跨全部时间搜索
                $startDate = '';
                $endDate = '';
            }
        }

        $members = TeamMember::findMembersByTeamId($teamId);
        $activities = Activity::findByTeamIdAndDateRange($teamId, $startDate, $endDate);
        if ($activityName !== '') {
            // 活动名称模糊匹配（不区分大小写）
            $activities = array_values(array_filter(
                $activities,
                static fn (array $a): bool => mb_stripos((string) $a['title'], $activityName) !== false
            ));
        }
        $counts = $this->teamCheckinCounts($teamId, $startDate, $endDate, $activities);

        // 成员合计 / 活动合计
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

        // 成员按合计签到次数倒序排列（合计相同保持原顺序）
        usort($members, static function (array $a, array $b) use ($memberTotal): int {
            return ($memberTotal[(int) $b['user_id']] ?? 0) <=> ($memberTotal[(int) $a['user_id']] ?? 0);
        });

        return [
            'members' => $members,
            'activities' => $activities,
            'counts' => $counts,
            'memberTotal' => $memberTotal,
            'activityTotal' => $activityTotal,
            'totalCheckins' => array_sum($memberTotal),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'activityName' => $activityName,
        ];
    }

    /**
     * 统计团队成员在指定日期范围内、各活动下的签到次数。
     * @return array<int, array<int, int>> [user_id => [activity_id => count]]
     */
    private function teamCheckinCounts(int $teamId, string $startDate, string $endDate, array $activities): array
    {
        if (empty($activities)) {
            return [];
        }
        $activityIds = array_map('intval', array_column($activities, 'id'));
        $placeholders = implode(',', array_fill(0, count($activityIds), '?'));

        // 日期可留空（按活动名称搜索时跨全部时间）
        $where = 'team_id = ?';
        $params = [$teamId];
        if ($startDate !== '') {
            $where .= ' AND checkin_date >= ?';
            $params[] = $startDate;
        }
        if ($endDate !== '') {
            $where .= ' AND checkin_date <= ?';
            $params[] = $endDate;
        }
        $where .= " AND activity_id IN ({$placeholders})";
        $params = array_merge($params, $activityIds);

        $rows = Db::fetchAll(
            "SELECT user_id, activity_id, COUNT(*) AS cnt
             FROM `checkins`
             WHERE {$where}
             GROUP BY user_id, activity_id",
            $params
        );

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['user_id']][(int) $row['activity_id']] = (int) $row['cnt'];
        }
        return $result;
    }

    private function validateDate(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    private function findTeamOrFail(int $id): array
    {
        $team = Team::findById($id);
        if (!$team) {
            $this->error('团队不存在', admin_url('/admin/teams'));
            return [];
        }
        return $team;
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
}