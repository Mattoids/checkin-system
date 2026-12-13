<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Model\User;

abstract class BaseController
{
    protected function view(Request $request): View
    {
        return $request->view;
    }

    protected function currentUser(): ?array
    {
        $userId = Session::get('user_id');
        if (!$userId) {
            return null;
        }
        return User::findById((int) $userId);
    }

    protected function requireAuth(): array
    {
        $user = $this->currentUser();
        if (!$user) {
            Response::redirect('/auth/login?back=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
        }
        return $user;
    }

    /**
     * 需要登录的操作：AJAX 返回 401 + 弹窗登录地址；普通请求重定向到登录提示页。
     */
    protected function requireAuthAction(Request $request): array
    {
        $user = $this->currentUser();
        if (!$user) {
            $back = urlencode($_SERVER['REQUEST_URI'] ?? '/');
            if ($request->isAjax()) {
                Response::json(['code' => 401, 'message' => '请先登录', 'data' => []], 401);
            }
            Response::redirect('/me?auth_required=1&back=' . $back);
        }
        return $user;
    }

    protected function loginUrl(string $back = '/'): string
    {
        return '/auth/login?popup=1&back=' . urlencode($back);
    }

    protected function loginUser(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user', $user);
        // 签发「记住我」长期令牌：同一客户端已有有效令牌时复用，hash 保持稳定；
        // 会话失效后的自动恢复仍会轮换令牌（防重放）。
        \App\Service\RememberService::issue((int) $user['id'], true);
    }

    protected function logoutUser(): void
    {
        $userId = (int) Session::get('user_id', 0);
        // 同时作废数据库中的长期令牌
        \App\Service\RememberService::clear($userId > 0 ? $userId : null);
        Session::delete('user_id');
        Session::delete('user');
        Session::regenerate();
    }

    protected function jsonSuccess(array $data = [], string $message = 'ok'): void
    {
        Response::json(['code' => 0, 'message' => $message, 'data' => $data]);
    }

    protected function jsonError(string $message = 'error', int $code = 1): void
    {
        Response::json(['code' => $code, 'message' => $message, 'data' => []]);
    }
}
