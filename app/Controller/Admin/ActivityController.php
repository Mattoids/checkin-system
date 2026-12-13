<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Model\Activity;
use App\Model\Team;
use App\Service\ActivityService;

/**
 * 管理端活动管理：列表 / 创建 / 编辑 / 删除。
 * 管理员可跨团队管理所有活动，不受前台「仅本团队」限制。
 */
final class ActivityController extends BaseController
{
    private ActivityService $activityService;

    public function __construct()
    {
        $this->activityService = new ActivityService();
    }

    public function list(Request $request): void
    {
        $this->requireAdmin();

        $search = trim((string) $request->get('search', ''));
        $teamId = (int) $request->get('team_id', 0);

        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $where .= ' AND a.title LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if ($teamId > 0) {
            $where .= ' AND a.team_id = ?';
            $params[] = $teamId;
        }

        $total = (int) (Db::fetch("SELECT COUNT(*) AS cnt FROM `activities` a WHERE {$where}", $params)['cnt'] ?? 0);
        $pg = $this->pagination($total);

        $activities = Db::fetchAll(
            "SELECT a.*, t.name AS team_name,
                    (SELECT COUNT(*) FROM `checkins` c WHERE c.activity_id = a.id) AS checkin_count
             FROM `activities` a
             LEFT JOIN `teams` t ON t.id = a.team_id
             WHERE {$where}
             ORDER BY a.id DESC
             LIMIT {$pg['limit']} OFFSET {$pg['offset']}",
            $params
        );

        $teams = $this->allTeams();

        Response::html($this->render($request, 'activities', [
            'pageTitle' => '活动管理',
            'activeNav' => 'activities',
            'activities' => $activities,
            'teams' => $teams,
            'search' => $search,
            'teamId' => $teamId,
            'pg' => $pg,
        ]));
    }

    public function create(Request $request): void
    {
        $this->requireAdmin();
        Response::html($this->render($request, 'activity_form', [
            'pageTitle' => '创建活动',
            'activeNav' => 'activities',
            'activity' => null,
            'teams' => $this->allTeams(),
        ]));
    }

    public function store(Request $request): void
    {
        $this->requireAdmin();
        $validation = $this->activityService->validate($request->all());

        if (!$validation['valid']) {
            $this->error(implode('；', $validation['errors']), admin_url('/admin/activities/create'));
        }

        $data = $validation['data'];
        $data['act_id'] = $this->activityService->generateActId();
        // 管理员创建的活动没有对应前台用户，creator_id 置 0 作为标记
        $data['creator_id'] = 0;

        Activity::create($data);
        $this->success('活动创建成功', admin_url('/admin/activities'));
    }

    public function edit(Request $request, array $params): void
    {
        $this->requireAdmin();
        $activity = $this->findActivityOrFail((string) ($params['id'] ?? ''));

        Response::html($this->render($request, 'activity_form', [
            'pageTitle' => '编辑活动',
            'activeNav' => 'activities',
            'activity' => $activity,
            'teams' => $this->allTeams(),
        ]));
    }

    public function update(Request $request, array $params): void
    {
        $this->requireAdmin();
        $activity = $this->findActivityOrFail((string) ($params['id'] ?? ''));
        $validation = $this->activityService->validate($request->all(), true);

        if (!$validation['valid']) {
            $this->error(implode('；', $validation['errors']), admin_url('/admin/activities/' . $activity['act_id'] . '/edit'));
        }

        $data = $validation['data'];
        // 全网活动不允许设为默认
        if ($data['team_id'] === null) {
            $data['is_default'] = 0;
        }

        Activity::update((int) $activity['id'], $data);
        $this->success('活动已更新', admin_url('/admin/activities'));
    }

    public function delete(Request $request, array $params): void
    {
        $this->requireAdmin();
        $activity = $this->findActivityOrFail((string) ($params['id'] ?? ''));

        Db::begin();
        try {
            Db::delete('checkins', 'activity_id = ?', [$activity['id']]);
            Activity::delete((int) $activity['id']);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            $this->error('删除失败：' . $e->getMessage(), admin_url('/admin/activities'));
            return;
        }

        $this->success('活动已删除', admin_url('/admin/activities'));
    }

    /**
     * @return array<array<string,mixed>>
     */
    private function allTeams(): array
    {
        return Db::fetchAll("SELECT id, name FROM `teams` ORDER BY id DESC");
    }

    private function findActivityOrFail(string $actId): array
    {
        $activity = Activity::findByActId($actId);
        if (!$activity) {
            $this->error('活动不存在', admin_url('/admin/activities'));
            return [];
        }
        return $activity;
    }
}