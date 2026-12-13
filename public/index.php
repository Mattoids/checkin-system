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

// ===== 安全入口（ADMIN_ENTRY）=====
// 配置 ADMIN_ENTRY 后，所有管理端 URL 都必须携带 /{ADMIN_ENTRY} 前缀，不依赖任何 cookie。
// 带前缀访问时剥离前缀，令后续路由与中间件使用干净路径；
// 不带前缀直接访问 /admin... 一律返回 404。未配置（缺省）则保持直接访问（兼容）。
// 页面内的管理端链接/表单/重定向统一通过 admin_url() 生成，自动携带入口前缀。
// 注意：入口串不可与现有前台路由冲突，否则前缀会被误剥离。
$adminEntry = trim((string) env('ADMIN_ENTRY', ''));
if ($adminEntry !== '') {
    $prefix = '/' . trim($adminEntry, '/');
    $path = $request->path();

    if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
        // 带入口前缀：剥离前缀，令后续路由与中间件使用干净路径
        $remainder = substr($path, strlen($prefix));
        if ($remainder === '' || $remainder === false) {
            $remainder = '/';
        }
        $uri = $request->uri();
        $qpos = strpos($uri, '?');
        $query = $qpos === false ? '' : substr($uri, $qpos);
        $_SERVER['REQUEST_URI'] = $remainder . $query;
    } elseif ($path === '/admin' || strpos($path, '/admin/') === 0) {
        // 管理端路径但未带入口前缀：一律拒绝访问
        Response::error('Page not found', 404);
        exit;
    }
    // 非管理端路径（前台）不受影响，继续正常路由
}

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
