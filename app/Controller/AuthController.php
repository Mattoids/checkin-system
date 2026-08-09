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

    public function callback(Request $request): void
    {
        $back = $this->safeBack($request->get('back', '/'));
        $popup = $request->get('popup', '');
        $code = $request->get('code', '');
        $state = $request->get('state', '');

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

    private function renderPopupClose(string $back): void
    {
        $view = new \App\Core\View();
        $html = $view->render('auth/popup_callback', [
            'title' => '登录成功',
            'back' => $back,
        ], null);
        Response::html($html);
    }

    private function safeBack(string $back): string
    {
        $path = parse_url($back, PHP_URL_PATH) ?: '/';
        $forbidden = ['/auth/login', '/auth/wechat/callback', '/auth/logout'];
        foreach ($forbidden as $item) {
            if (str_starts_with($path, $item)) {
                return '/';
            }
        }
        return $back;
    }
}
