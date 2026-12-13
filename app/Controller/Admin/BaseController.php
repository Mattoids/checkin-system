<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Model\Admin;

/**
 * 管理端控制器基类：提供独立于前台用户的会话校验与视图渲染。
 * 管理端账号存于独立的 admins 表，会话键为 admin_id / admin，与前台 user_id 互不干扰。
 */
abstract class BaseController
{
    protected function view(Request $request): View
    {
        return $request->view;
    }

    /**
     * 当前登录的管理员；未登录返回 null。
     * @return array<string,mixed>|null
     */
    protected function currentAdmin(): ?array
    {
        $adminId = Session::get('admin_id');
        if (!$adminId) {
            return null;
        }
        $admin = Admin::findById((int) $adminId);
        if (!$admin) {
            // 账号已被删除或改名，使会话失效
            Session::delete('admin_id');
            Session::delete('admin');
            return null;
        }
        return $admin;
    }

    /**
     * 要求必须已登录；未登录跳转登录页。
     * @return array<string,mixed>
     */
    protected function requireAdmin(): array
    {
        $admin = $this->currentAdmin();
        if (!$admin) {
            Response::redirect(admin_url('/admin/login'));
        }
        return $admin;
    }

    /**
     * 渲染管理端视图。自动注入布局所需的公共变量（当前管理员、闪存消息、导航高亮）。
     * @param array<string,mixed> $data 模板变量
     */
    protected function render(Request $request, string $template, array $data = []): string
    {
        $data = array_merge($data, [
            'pageTitle' => $data['pageTitle'] ?? '管理后台',
            'admin' => $this->currentAdmin(),
            'flash' => $this->takeFlash(),
            'activeNav' => $data['activeNav'] ?? '',
        ]);
        return $this->view($request)->render('admin/' . $template, $data, 'admin/layout');
    }

    protected function redirect(string $url): void
    {
        Response::redirect($url);
    }

    protected function success(string $message, string $redirect = ''): void
    {
        $this->flash($message);
        $this->redirect($redirect !== '' ? $redirect : admin_url('/admin'));
    }

    protected function error(string $message, string $redirect = ''): void
    {
        $this->flash($message, true);
        if ($redirect !== '') {
            $this->redirect($redirect);
        }
        $this->redirect($_SERVER['HTTP_REFERER'] ?? admin_url('/admin'));
    }

    /**
     * 一次性闪存消息（读取后清除）。
     */
    protected function flash(string $message, bool $isError = false): void
    {
        $_SESSION['admin_flash'] = ['message' => $message, 'type' => $isError ? 'error' : 'success'];
    }

    protected function takeFlash(): ?array
    {
        if (!isset($_SESSION['admin_flash'])) {
            return null;
        }
        $flash = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        return $flash;
    }

    /**
     * 分页参数。$total 为记录总数，$limit 为每页条数。
     * @return array<string,int|bool>
     */
    protected function pagination(int $total, int $limit = 20): array
    {
        $page = (int) ($_GET['page'] ?? 1);
        if ($page < 1) {
            $page = 1;
        }
        $totalPages = (int) max(1, (int) ceil($total / $limit));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $limit;
        $hasPrev = $page > 1;
        $hasNext = $page < $totalPages;
        return [
            'page' => $page,
            'limit' => $limit,
            'offset' => $offset,
            'total' => $total,
            'totalPages' => $totalPages,
            'hasPrev' => $hasPrev,
            'hasNext' => $hasNext,
            'prevUrl' => $hasPrev ? $this->paginationUrl($page - 1) : '',
            'nextUrl' => $hasNext ? $this->paginationUrl($page + 1) : '',
        ];
    }

    /**
     * 构造分页链接：白名单保留各列表页的筛选参数（search / team_id），
     * 其他参数（如主机伪静态注入的 s）一律丢弃。
     */
    protected function paginationUrl(int $page): string
    {
        $query = [];
        foreach (['search', 'team_id'] as $key) {
            $value = $_GET[$key] ?? null;
            if (is_scalar($value) && (string) $value !== '') {
                $query[$key] = $value;
            }
        }
        $query['page'] = $page;
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        // 安全入口中间件已把 REQUEST_URI 中的入口前缀剥离，
        // 这里必须经 admin_url() 补回，否则分页链接会因缺失前缀被拦截（404）
        return admin_url($path) . '?' . http_build_query($query);
    }

    /**
     * 读取当前登录管理员，不强制登录（用于判断是否已登录并决定跳转）。
     * @return array<string,mixed>|null
     */
    protected function admin(): ?array
    {
        return $this->currentAdmin();
    }

    protected function loginAdmin(array $admin): void
    {
        Session::regenerate();
        Session::set('admin_id', (int) $admin['id']);
        Session::set('admin', $admin);
        Admin::touchLogin((int) $admin['id'], $this->clientIp());
    }

    protected function logoutAdmin(): void
    {
        Session::delete('admin_id');
        Session::delete('admin');
        Session::regenerate();
    }

    protected function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    protected function jsonSuccess(array $data = [], string $message = 'ok'): void
    {
        Response::json(['code' => 0, 'message' => $message, 'data' => $data]);
    }

    protected function jsonError(string $message = 'error', int $code = 1): void
    {
        Response::json(['code' => $code, 'message' => $message, 'data' => []], 200);
    }
}