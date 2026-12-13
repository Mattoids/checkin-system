<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Model\Team;
use App\Model\TeamMember;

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