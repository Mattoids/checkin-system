<?php
declare(strict_types=1);

use App\Controller\ActivityController;
use App\Controller\AuthController;
use App\Controller\CheckinController;
use App\Controller\TeamController;
use App\Controller\UserController;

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
