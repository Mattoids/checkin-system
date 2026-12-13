<?php
declare(strict_types=1);

namespace App\Service;

use App\Core\Response;

final class WechatService
{
    private string $appId;
    private string $appSecret;
    private string $callback;

    public function __construct(array $config)
    {
        $this->appId = $config['app_id'] ?? '';
        $this->appSecret = $config['app_secret'] ?? '';
        $this->callback = $config['callback'] ?? '/auth/wechat/callback';
    }

    public function enabled(): bool
    {
        return $this->appId !== '' && $this->appSecret !== '';
    }

    public function loginUrl(string $back = '/', bool $popup = false): string
    {
        $callback = $this->absoluteUrl($this->callback) . '?back=' . urlencode($back);
        if ($popup) {
            $callback .= '&popup=1';
        }
        $state = bin2hex(random_bytes(8));
        $_SESSION['wechat_state'] = $state;

        $params = [
            'appid' => $this->appId,
            'redirect_uri' => $callback,
            'response_type' => 'code',
            // snsapi_base：静默授权，用户无感知，仅换取 openid（拿不到昵称/头像）
            'scope' => 'snsapi_base',
            'state' => $state,
        ];

        return 'https://open.weixin.qq.com/connect/oauth2/authorize?'
            . http_build_query($params)
            . '#wechat_redirect';
    }

    /**
     * 通过 code 换取 access_token 和 openid，再获取用户信息。
     * 如果未配置真实微信参数，开发环境会进入模拟流程。
     */
    public function handleCallback(string $code, string $state): ?array
    {
        if (empty($_SESSION['wechat_state']) || !hash_equals($_SESSION['wechat_state'], $state)) {
            return null;
        }
        unset($_SESSION['wechat_state']);

        if (!$this->enabled()) {
            return null;
        }

        $tokenUrl = 'https://api.weixin.qq.com/sns/oauth2/access_token?' . http_build_query([
            'appid' => $this->appId,
            'secret' => $this->appSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
        ]);

        $token = $this->httpGet($tokenUrl);
        if (empty($token['openid'])) {
            return null;
        }

        // snsapi_base 静默授权只返回 openid/unionid，用户无感知；
        // 不去请求 sns/userinfo（该接口需要 snsapi_userinfo scope，静默模式下会失败）。
        return [
            'openid' => $token['openid'],
            'unionid' => $token['unionid'] ?? '',
            'nickname' => '',
            'avatar' => '',
        ];
    }

    /**
     * 开发环境模拟用户，仅当未配置微信参数时使用。
     */
    public function mockUser(): array
    {
        // 开发环境：按「设备标识」生成稳定的 mock openid。
        // 之前的 md5(time()) 每秒都变，导致每次一键登录都被当成新用户，
        // 既无法验证「同设备复用令牌」，数据库也会不断堆积测试账号。
        $device = $_COOKIE['checkin_mock_device'] ?? '';
        if (!preg_match('/^[a-f0-9]{32}$/', $device)) {
            $device = bin2hex(random_bytes(16));
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                setcookie('checkin_mock_device', $device, [
                    'expires' => time() + 31536000,
                    'path' => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
                $_COOKIE['checkin_mock_device'] = $device;
            }
        }
        $seed = substr(md5($device), 0, 8);
        return [
            'openid' => 'mock_' . $seed,
            'unionid' => '',
            'nickname' => '测试用户' . strtoupper($seed),
            'avatar' => '',
        ];
    }

    private function absoluteUrl(string $path): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . $path;
    }

    private function httpGet(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response === false) {
            return [];
        }

        $data = json_decode($response, true);
        return is_array($data) ? $data : [];
    }
}
