<?php
/**
 * PHP 内置服务器路由脚本（仅用于本地端到端测试）。
 *
 * 用法：php -S 127.0.0.1:8765 tests/server_router.php
 * 静态文件直接返回，其余请求全部转发到 public/index.php（前端控制器）。
 */
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = $path === false ? '/' : $path;
$publicDir = dirname(__DIR__) . '/public';

// 真实存在的静态文件（css/js/图片）直接交给内置服务器返回
if ($path !== '/' && is_file($publicDir . $path)) {
    return false;
}

// 其余全部转发到前端控制器
require $publicDir . '/index.php';