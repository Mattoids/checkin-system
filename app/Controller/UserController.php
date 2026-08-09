<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Model\Activity;
use App\Model\Checkin;
use App\Model\Team;
use App\Model\User;

final class UserController extends BaseController
{
    public function me(Request $request): void
    {
        $user = $this->currentUser();
        $userId = $user ? (int) $user['id'] : 0;

        $activities = $user ? Activity::findByCreator($userId) : [];
        $teams = $user ? Team::findByUserId($userId) : [];
        $checkins = $user ? Checkin::findByUser($userId) : [];

        $html = $this->view($request)->render('user/me', [
            'title' => '我的',
            'user' => $user,
            'activities' => $activities,
            'teams' => $teams,
            'checkins' => $checkins,
            'nav' => 'me',
        ]);
        Response::html($html);
    }

    public function updateName(Request $request): void
    {
        $user = $this->requireAuthAction($request);
        $name = $request->post('nickname', '');

        if (!User::updateNickname((int) $user['id'], $name)) {
            $this->jsonError('用户名不能为空或超过 32 字');
        }

        $fresh = User::findById((int) $user['id']);
        $this->loginUser($fresh);

        $this->jsonSuccess(['nickname' => $fresh['nickname']], '修改成功');
    }

    public function updatePassword(Request $request): void
    {
        $user = $this->requireAuthAction($request);
        $username = $request->post('username', '');
        $oldPassword = $request->post('old_password', null);
        $newPassword = $request->post('new_password', '');

        if ($username === '' || $username !== ($user['username'] ?? '')) {
            $this->jsonError('用户名不匹配');
        }

        $result = User::updatePassword((int) $user['id'], $oldPassword, $newPassword);

        if (!$result['success']) {
            $this->jsonError($result['message']);
        }

        $this->jsonSuccess([], $result['message']);
    }
}
