<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Model\User;

/**
 * 管理端用户管理：列表 / 详情 / 删除 / 合并 / 清空密码。
 * 管理员可跨团队查看所有用户，不受前台「仅本团队」限制。
 */
final class UserController extends BaseController
{
    public function list(Request $request): void
    {
        $this->requireAdmin();

        $search = trim((string) $request->get('search', ''));

        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $where = '(u.username LIKE ? OR u.nickname LIKE ?)';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }

        $total = (int) (Db::fetch("SELECT COUNT(*) AS cnt FROM `users` u WHERE {$where}", $params)['cnt'] ?? 0);
        $pg = $this->pagination($total);

        $users = Db::fetchAll(
            "SELECT u.*,
                    (SELECT COUNT(*) FROM `team_members` tm WHERE tm.user_id = u.id) AS team_count,
                    (SELECT COUNT(*) FROM `checkins` c WHERE c.user_id = u.id) AS checkin_count
             FROM `users` u
             WHERE {$where}
             ORDER BY u.id DESC
             LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
            $params
        );

        Response::html($this->render($request, 'users', [
            'pageTitle' => '用户管理',
            'activeNav' => 'users',
            'users' => $users,
            'search' => $search,
            'pg' => $pg,
        ]));
    }

    public function detail(Request $request, array $params): void
    {
        $this->requireAdmin();
        $userId = (int) ($params['id'] ?? 0);
        $user = User::findById($userId);
        if (!$user) {
            $this->error('用户不存在', admin_url('/admin/users'));
            return;
        }

        $teams = Db::fetchAll(
            "SELECT t.id, t.name, t.team_code, tm.role, tm.display_name, tm.joined_at
             FROM `teams` t
             INNER JOIN `team_members` tm ON tm.team_id = t.id
             WHERE tm.user_id = ?
             ORDER BY t.id DESC",
            [$userId]
        );

        $checkins = Db::fetchAll(
            "SELECT c.id, c.checkin_date, c.checkin_at, c.team_id,
                    a.title AS activity_title, a.act_id
             FROM `checkins` c
             INNER JOIN `activities` a ON a.id = c.activity_id
             WHERE c.user_id = ?
             ORDER BY c.checkin_at DESC
             LIMIT 20",
            [$userId]
        );

        Response::html($this->render($request, 'user_detail', [
            'pageTitle' => '用户详情',
            'activeNav' => 'users',
            'user' => $user,
            'teams' => $teams,
            'checkins' => $checkins,
        ]));
    }

    public function delete(Request $request, array $params): void
    {
        $this->requireAdmin();
        $userId = (int) ($params['id'] ?? 0);
        $user = User::findById($userId);
        if (!$user) {
            $this->error('用户不存在', admin_url('/admin/users'));
            return;
        }

        Db::begin();
        try {
            Db::delete('checkins', 'user_id = ?', [$userId]);
            Db::delete('team_members', 'user_id = ?', [$userId]);
            User::delete($userId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            $this->error('删除失败：' . $e->getMessage(), admin_url('/admin/users'));
            return;
        }

        $this->success('用户已删除', admin_url('/admin/users'));
    }

    /**
     * 合并用户：GET 展示合并表单（选择保留账号与被合并账号）。
     */
    public function mergeForm(Request $request): void
    {
        $this->requireAdmin();

        $search = trim((string) $request->get('search', ''));
        $where = '1=1';
        $params = [];
        if ($search !== '') {
            // 支持按用户名 / 昵称 / 团队内昵称筛选
            $where = '(u.username LIKE ? OR u.nickname LIKE ? OR EXISTS (
                SELECT 1 FROM `team_members` tm WHERE tm.user_id = u.id AND tm.display_name LIKE ?
            ))';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
        }

        $users = Db::fetchAll(
            "SELECT u.id, u.username, u.nickname,
                    (SELECT COUNT(*) FROM `checkins` c WHERE c.user_id = u.id) AS checkin_count,
                    (SELECT COUNT(*) FROM `team_members` tm WHERE tm.user_id = u.id) AS team_count
             FROM `users` u
             WHERE {$where}
             ORDER BY u.id ASC",
            $params
        );

        // 补充每个用户的团队内昵称（同一用户在不同团队可能有不同昵称）
        $teamNicksByUser = [];
        if (!empty($users)) {
            $ids = array_map('intval', array_column($users, 'id'));
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $memberships = Db::fetchAll(
                "SELECT tm.user_id, tm.display_name, t.name AS team_name
                 FROM `team_members` tm
                 INNER JOIN `teams` t ON t.id = tm.team_id
                 WHERE tm.user_id IN ({$ph})
                   AND tm.display_name IS NOT NULL
                   AND TRIM(tm.display_name) <> ''
                 ORDER BY tm.id ASC",
                $ids
            );
            foreach ($memberships as $m) {
                $teamNicksByUser[(int) $m['user_id']][] = [
                    'nickname' => trim((string) $m['display_name']),
                    'team_name' => (string) $m['team_name'],
                ];
            }
        }
        foreach ($users as &$u) {
            $u['team_nicknames'] = $teamNicksByUser[(int) $u['id']] ?? [];
        }
        unset($u);

        Response::html($this->render($request, 'merge_users', [
            'pageTitle' => '合并用户',
            'activeNav' => 'users',
            'users' => $users,
            'search' => $search,
        ]));
    }

    /**
     * 合并用户：POST 执行合并。
     */
    public function merge(Request $request): void
    {
        $this->requireAdmin();

        $targetId = (int) $request->post('target_id', 0);
        $sourceIds = $request->post('source_ids', []);
        $sourceIds = is_array($sourceIds) ? array_map('intval', $sourceIds) : [];
        $sourceIds = array_values(array_unique($sourceIds));

        if ($targetId <= 0) {
            $this->error('请选择保留账号', admin_url('/admin/users/merge'));
            return;
        }
        if (empty($sourceIds)) {
            $this->error('请至少选择一个被合并账号', admin_url('/admin/users/merge'));
            return;
        }

        $result = User::mergeInto($targetId, $sourceIds);
        if (!$result['success']) {
            $this->error($result['message'], admin_url('/admin/users/merge'));
            return;
        }

        $this->success('用户合并成功', admin_url('/admin/users'));
    }

    /**
     * 清空用户登录密码（置为空），清空后该用户仅用用户名即可匿名登录。
     */
    public function clearPassword(Request $request, array $params): void
    {
        $this->requireAdmin();
        $userId = (int) ($params['id'] ?? 0);

        $result = User::clearPassword($userId);
        if (!$result['success']) {
            $this->error($result['message'], admin_url('/admin/users'));
            return;
        }

        $this->success($result['message'], admin_url('/admin/users'));
    }
}