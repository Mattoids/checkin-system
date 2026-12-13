<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Model\User;
use App\Service\WechatService;

final class AuthController extends BaseController
{
    private WechatService $wechat;

    public function __construct()
    {
        global $config;
        $this->wechat = new WechatService($config['wechat'] ?? []);
    }

    public function login(Request $request): void
    {
        $back = $this->safeBack($request->get('back', '/'));
        $popup = $request->get('popup', '');

        if ($this->wechat->enabled()) {
            $loginUrl = $this->wechat->loginUrl($back, (bool) $popup);
            Response::redirect($loginUrl);
        }

        // 开发环境：直接生成一个模拟用户并登录
        $user = User::findOrCreateWechat($this->wechat->mockUser());
        $this->loginUser($user);

        if ($popup) {
            $this->renderPopupClose($back);
        }
        Response::redirect($back);
    }

    /**
     * 发起「绑定微信」：必须已登录。记住当前用户 id，走微信授权；
     * 回调时把拿到的 openid 绑定到该用户，而不是切换/新建账号。
     */
    public function bindWechat(Request $request): void
    {
        $user = $this->currentUser();
        if (!$user) {
            Response::redirect('/me?auth_required=1');
        }

        $back = $this->safeBack($request->get('back', '/me'));
        $popup = $request->get('popup', '');

        if (!$this->wechat->enabled()) {
            // 开发环境：直接把模拟 openid 绑定到当前用户
            $info = $this->wechat->mockUser();
            $result = User::bindWechat((int) $user['id'], $info['openid'], $info['unionid'] ?? '');
            Session::set('user', $result['user'] ?? $user);
            if ($popup) {
                $this->renderPopupClose($back, '绑定成功');
            }
            Response::redirect($back);
        }

        // 标记这是绑定流程，记录发起绑定的用户 id
        Session::set('wechat_bind_uid', (int) $user['id']);
        $loginUrl = $this->wechat->loginUrl($back, (bool) $popup);
        Response::redirect($loginUrl);
    }

    public function callback(Request $request): void
    {
        $back = $this->safeBack($request->get('back', '/'));
        $popup = $request->get('popup', '');
        $code = $request->get('code', '');
        $state = $request->get('state', '');

        // 绑定流程：把 openid 挂到发起绑定的账号上，不切换登录态
        $bindUid = (int) Session::get('wechat_bind_uid', 0);
        if ($bindUid > 0) {
            Session::delete('wechat_bind_uid');
            $bindBack = $this->safeBack($request->get('back', '/me'));
            if (!$this->wechat->enabled()) {
                $info = $this->wechat->mockUser();
            } else {
                $info = $this->wechat->handleCallback($code, $state);
            }
            if (!$info) {
                Response::error('微信授权失败', 403);
            }
            $result = User::bindWechat($bindUid, (string) ($info['openid'] ?? ''), (string) ($info['unionid'] ?? ''));
            if (!$result['success']) {
                Response::error($result['message'], 400);
            }
            Session::set('user', $result['user']);
            if ($popup) {
                $this->renderPopupClose($bindBack, '绑定成功');
            }
            Response::redirect($bindBack);
        }

        if (!$this->wechat->enabled()) {
            $user = User::findOrCreateWechat($this->wechat->mockUser());
        } else {
            $info = $this->wechat->handleCallback($code, $state);
            if (!$info) {
                Response::error('微信授权失败', 403);
            }
            $user = User::findOrCreateWechat($info);
        }

        $this->loginUser($user);

        if ($popup) {
            $this->renderPopupClose($back);
        }
        Response::redirect($back);
    }

    public function logout(): void
    {
        $this->logoutUser();
        Response::redirect('/');
    }

    /**
     * 匿名登录/注册：用户名不存在则创建，存在则校验密码。
     */
    public function anonymousLogin(Request $request): void
    {
        $username = $request->post('username', '');
        $password = $request->post('password', null);

        $result = User::anonymousLogin($username, $password);

        if (!$result['success']) {
            $this->jsonError($result['message']);
        }

        $this->loginUser($result['user']);
        $this->jsonSuccess(['nickname' => $result['user']['nickname']], $result['message']);
    }

    private function renderPopupClose(string $back, string $title = '登录成功'): void
    {
        $view = new \App\Core\View();
        $html = $view->render('auth/popup_callback', [
            'title' => $title,
            'back' => $back,
        ], null);
        Response::html($html);
    }

    private function safeBack(string $back): string
    {
        $path = parse_url($back, PHP_URL_PATH) ?: '/';
        $forbidden = ['/auth/login', '/auth/wechat/callback', '/auth/wechat/bind', '/auth/logout'];
        foreach ($forbidden as $item) {
            if (str_starts_with($path, $item)) {
                return '/';
            }
        }
        return $back;
    }
}
