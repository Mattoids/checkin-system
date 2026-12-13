<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Db;
use App\Core\Request;
use App\Core\Response;

/**
 * 管理端仪表盘：总量统计 + 最近签到动态。
 */
final class DashboardController extends BaseController
{
    public function index(Request $request): void
    {
        $this->requireAdmin();

        $stats = [
            'users' => $this->count('users'),
            'teams' => $this->count('teams'),
            'activities' => $this->count('activities'),
            'checkins' => $this->count('checkins'),
        ];

        $recentCheckins = Db::fetchAll(
            "SELECT c.id, c.checkin_at, c.checkin_date,
                    COALESCE(NULLIF(tm.display_name, ''), u.nickname, u.username) AS user_name,
                    a.title AS activity_title, a.id AS activity_id
             FROM `checkins` c
             INNER JOIN `users` u ON u.id = c.user_id
             INNER JOIN `activities` a ON a.id = c.activity_id
             LEFT JOIN `team_members` tm ON tm.team_id = c.team_id AND tm.user_id = c.user_id
             ORDER BY c.checkin_at DESC, c.id DESC
             LIMIT 10"
        );

        Response::html($this->render($request, 'dashboard', [
            'pageTitle' => '仪表盘',
            'activeNav' => 'dashboard',
            'stats' => $stats,
            'recentCheckins' => $recentCheckins,
        ]));
    }

    private function count(string $table): int
    {
        $row = Db::fetch("SELECT COUNT(*) AS cnt FROM `{$table}`");
        return (int) ($row['cnt'] ?? 0);
    }
}