<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// 安全：防止直接访问应用目录内的 PHP 文件
if (basename(__DIR__) !== 'public') {
    http_response_code(403);
    exit('Forbidden');
}

require APP_ROOT . '/app/bootstrap.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

$request = new Request();
$router = new Router();
$view = new View();

// 管理端总开关：ADMIN_ENABLED 未开启时，拒绝访问所有 /admin 路径（含登录页）。
// 默认关闭（fail-closed），需在 .env 显式设置 ADMIN_ENABLED=true 才能启用。
$router->middleware(function (Request $req) {
    $path = $req->path();
    $isAdminPath = $path === '/admin' || strpos($path, '/admin/') === 0;
    if ($isAdminPath && !envBool('ADMIN_ENABLED', false)) {
        Response::error('管理端已停用，请在 .env 中设置 ADMIN_ENABLED=true 后重试', 403);
    }
    return null;
});

// 全局中间件：注入 view 到请求属性，供控制器使用
$router->middleware(function (Request $req) use ($view) {
    $req->view = $view;
    return null;
});

// CSRF 保护（POST 请求）
$router->middleware(function (Request $req) {
    if ($req->method() !== 'POST') {
        return null;
    }

    $skip = ['/auth/login', '/auth/wechat/callback', '/auth/anonymous/login'];
    if (in_array($req->path(), $skip, true)) {
        return null;
    }

    $token = $req->post('_token', '');
    if (!Session::validateCsrfToken($token)) {
        if ($req->isAjax()) {
            Response::json(['code' => 403, 'message' => 'CSRF token 无效', 'data' => []], 403);
        }
        Response::error('CSRF token 无效', 403);
    }

    return null;
});

require APP_ROOT . '/app/routes.php';

$router->dispatch($request);
