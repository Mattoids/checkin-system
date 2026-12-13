<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Model\Admin;

/**
 * 管理端认证：登录 / 退出 / 修改密码。
 * 账号存于独立的 admins 表，与前台用户体系完全隔离。
 */
final class AuthController extends BaseController
{
    /**
     * 登录页：GET 展示表单，POST 校验凭据。
     */
    public function login(Request $request): void
    {
        if ($this->currentAdmin()) {
            $this->redirect(admin_url('/admin'));
            return;
        }

        $error = '';
        $username = '';

        if ($request->isPost()) {
            $username = trim((string) $request->post('username', ''));
            $password = (string) $request->post('password', '');

            $admin = $username !== '' ? Admin::findByUsername($username) : null;
            if (!$admin || !Admin::verifyPassword($admin, $password)) {
                $error = '用户名或密码错误';
            } else {
                $this->loginAdmin($admin);
                $this->redirect(admin_url('/admin'));
                return;
            }
        }

        Response::html($this->view($request)->render('admin/login', [
            'error' => $error,
            'username' => $username,
            'flash' => $this->takeFlash(),
        ], null));
    }

    public function logout(Request $request): void
    {
        $this->logoutAdmin();
        $this->flash('已退出登录');
        $this->redirect(admin_url('/admin/login'));
    }

    /**
     * 修改密码：GET 展示表单，POST 校验原密码并更新。
     */
    public function changePassword(Request $request): void
    {
        $admin = $this->requireAdmin();

        if ($request->isPost()) {
            $old = (string) $request->post('old_password', '');
            $new = (string) $request->post('new_password', '');
            $confirm = (string) $request->post('confirm_password', '');

            if ($new === '' || $confirm === '') {
                $this->error('新密码不能为空', admin_url('/admin/change-password'));
            }
            if ($new !== $confirm) {
                $this->error('两次输入的新密码不一致', admin_url('/admin/change-password'));
            }

            $result = Admin::changePassword((int) $admin['id'], $old, $new);
            if (!$result['success']) {
                $this->error($result['message'], admin_url('/admin/change-password'));
            }

            // 密码已变更，强制重新登录
            $this->flash('密码修改成功，请使用新密码重新登录');
            $this->logoutAdmin();
            $this->redirect(admin_url('/admin/login'));
            return;
        }

        Response::html($this->render($request, 'change_password', [
            'pageTitle' => '修改密码',
            'activeNav' => '',
        ]));
    }
}