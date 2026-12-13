<?php
declare(strict_types=1);

use App\Controller\ActivityController;
use App\Controller\AuthController;
use App\Controller\CheckinController;
use App\Controller\TeamController;
use App\Controller\UserController;

use App\Controller\Admin\AuthController as AdminAuthController;
use App\Controller\Admin\DashboardController as AdminDashboardController;
use App\Controller\Admin\ActivityController as AdminActivityController;
use App\Controller\Admin\UserController as AdminUserController;
use App\Controller\Admin\TeamController as AdminTeamController;

/** @var App\Core\Router $router */

// 首页 / 签到
$router->get('/', [CheckinController::class, 'index']);
$router->get('/checkin/{id}', [CheckinController::class, 'show']);
$router->post('/checkin/{id}', [CheckinController::class, 'store']);

// 统计
$router->get('/statistics', [CheckinController::class, 'statistics']);

// 认证
$router->get('/auth/login', [AuthController::class, 'login']);
$router->get('/auth/wechat/callback', [AuthController::class, 'callback']);
$router->get('/auth/wechat/bind', [AuthController::class, 'bindWechat']);
$router->get('/auth/logout', [AuthController::class, 'logout']);
$router->post('/auth/anonymous/login', [AuthController::class, 'anonymousLogin']);

// 我的
$router->get('/me', [UserController::class, 'me']);
$router->post('/me/name', [UserController::class, 'updateName']);
$router->post('/me/password', [UserController::class, 'updatePassword']);

// 活动
$router->get('/activity/list', [ActivityController::class, 'list']);
$router->get('/activity/create', [ActivityController::class, 'create']);
$router->post('/activity/store', [ActivityController::class, 'store']);
$router->get('/activity/{id}', [ActivityController::class, 'show']);
$router->get('/activity/{id}/edit', [ActivityController::class, 'edit']);
$router->post('/activity/{id}/update', [ActivityController::class, 'update']);
$router->post('/activity/{id}/delete', [ActivityController::class, 'delete']);
$router->post('/activity/{id}/set-default', [ActivityController::class, 'setDefault']);
$router->get('/activity/{id}/merge', [ActivityController::class, 'mergeForm']);
$router->post('/activity/{id}/merge', [ActivityController::class, 'merge']);
$router->get('/activity/{id}/draw', [ActivityController::class, 'drawForm']);
$router->post('/activity/{id}/draw', [ActivityController::class, 'draw']);
$router->post('/activity/{id}/draw/number', [ActivityController::class, 'drawNumber']);

// 团队
$router->get('/team/list', [TeamController::class, 'list']);
$router->get('/team/create', [TeamController::class, 'create']);
$router->post('/team/store', [TeamController::class, 'store']);
$router->get('/team/{id}', [TeamController::class, 'show']);
$router->get('/team/join/{code}', [TeamController::class, 'join']);
$router->post('/team/{id}/invite', [TeamController::class, 'invite']);
$router->post('/team/{id}/display-name', [TeamController::class, 'updateDisplayName']);
$router->post('/team/{id}/remark', [TeamController::class, 'updateTeamRemark']);
$router->post('/team/{id}/kick', [TeamController::class, 'kick']);
$router->post('/team/{id}/transfer', [TeamController::class, 'transfer']);
$router->post('/team/{id}/leave', [TeamController::class, 'leave']);
$router->post('/team/{id}/set-admin', [TeamController::class, 'setAdmin']);
$router->post('/team/{id}/unset-admin', [TeamController::class, 'unsetAdmin']);
$router->get('/team/{id}/activities', [TeamController::class, 'activities']);
$router->get('/team/{id}/dashboard', [TeamController::class, 'dashboard']);
$router->get('/team/{id}/export', [TeamController::class, 'export']);

/* -------------------------------------------------------------------------
 * 管理端（Admin）
 * 独立会话键 admin_id，账号存于 admins 表，与前台用户体系隔离。
 * 路由顺序：字面量路径（login / logout / change-password / store 等）须先于
 * 带参数路径（{id}）注册，避免字面量被参数通配。
 * ---------------------------------------------------------------------- */

// 仪表盘
$router->get('/admin', [AdminDashboardController::class, 'index']);

// 认证
$router->get('/admin/login', [AdminAuthController::class, 'login']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->get('/admin/logout', [AdminAuthController::class, 'logout']);
$router->get('/admin/change-password', [AdminAuthController::class, 'changePassword']);
$router->post('/admin/change-password', [AdminAuthController::class, 'changePassword']);

// 活动管理
$router->get('/admin/activities', [AdminActivityController::class, 'list']);
$router->get('/admin/activities/create', [AdminActivityController::class, 'create']);
$router->post('/admin/activities/store', [AdminActivityController::class, 'store']);
$router->get('/admin/activities/{id}/edit', [AdminActivityController::class, 'edit']);
$router->post('/admin/activities/{id}/update', [AdminActivityController::class, 'update']);
$router->post('/admin/activities/{id}/delete', [AdminActivityController::class, 'delete']);

// 用户管理
// 注意：字面量 /admin/users/merge 须先于 /admin/users/{id} 注册，
// 否则 {id} 会把 "merge" 通配成参数。
$router->get('/admin/users', [AdminUserController::class, 'list']);
$router->get('/admin/users/merge', [AdminUserController::class, 'mergeForm']);
$router->post('/admin/users/merge', [AdminUserController::class, 'merge']);
$router->get('/admin/users/{id}', [AdminUserController::class, 'detail']);
$router->post('/admin/users/{id}/delete', [AdminUserController::class, 'delete']);
$router->post('/admin/users/{id}/clear-password', [AdminUserController::class, 'clearPassword']);

// 团队管理
$router->get('/admin/teams', [AdminTeamController::class, 'list']);
$router->get('/admin/teams/create', [AdminTeamController::class, 'create']);
$router->post('/admin/teams/store', [AdminTeamController::class, 'store']);
$router->get('/admin/teams/{id}/edit', [AdminTeamController::class, 'edit']);
$router->post('/admin/teams/{id}/update', [AdminTeamController::class, 'update']);
$router->post('/admin/teams/{id}/delete', [AdminTeamController::class, 'delete']);
$router->get('/admin/teams/{id}/members', [AdminTeamController::class, 'members']);
$router->post('/admin/teams/{id}/members/role', [AdminTeamController::class, 'setRole']);
$router->post('/admin/teams/{id}/members/remove', [AdminTeamController::class, 'removeMember']);
$router->get('/admin/teams/{id}/dashboard', [AdminTeamController::class, 'dashboard']);
$router->get('/admin/teams/{id}/export', [AdminTeamController::class, 'export']);
