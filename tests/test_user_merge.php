<?php
/**
 * 端到端测试：用户合并 + 清空密码。
 *
 * 使用独立的临时数据（2 个临时团队 / 3 个临时用户 / 临时签到 / 临时成员关系），
 * 跑真实模型代码路径，验证结果后彻底清理，不影响现有数据。
 *
 * 设计要点：
 *   - 临时团队 A：T(owner)、S1(member)        —— 制造「成员冲突」与「签到冲突」
 *   - 临时团队 B：S1(member)、S2(member)     —— T 不在其中，制造「成员/签到迁移」
 * 这样能同时覆盖「冲突丢弃」与「数据迁移」两条路径。
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Db;
use App\Model\User;

function out(string $msg): void { echo $msg . "\n"; }
function hr(): void { echo str_repeat('-', 62) . "\n"; }

$pass = 0;
$fail = 0;
function check(string $name, bool $cond): void {
    global $pass, $fail;
    if ($cond) { $pass++; out("  [PASS] {$name}"); }
    else { $fail++; out("  [FAIL] {$name}"); }
}

/** 按用户名 / 团队码清理所有临时数据，保证测试幂等 */
function cleanupTempData(): void {
    $userIds = array_column(Db::fetchAll('SELECT id FROM `users` WHERE username IN (?,?,?)', ['tmp_target', 'tmp_source1', 'tmp_source2']), 'id');
    $teamIds = array_column(Db::fetchAll('SELECT id FROM `teams` WHERE team_code IN (?,?)', ['TMPMGA0000000001', 'TMPMGB0000000001']), 'id');
    if ($userIds) {
        $ph = implode(',', array_fill(0, count($userIds), '?'));
        Db::query("DELETE FROM `checkins` WHERE user_id IN ({$ph})", $userIds);
        Db::query("DELETE FROM `team_members` WHERE user_id IN ({$ph})", $userIds);
        Db::query("DELETE FROM `users` WHERE id IN ({$ph})", $userIds);
    }
    if ($teamIds) {
        $ph = implode(',', array_fill(0, count($teamIds), '?'));
        Db::query("DELETE FROM `team_members` WHERE team_id IN ({$ph})", $teamIds);
        Db::query("DELETE FROM `checkins` WHERE team_id IN ({$ph})", $teamIds);
        Db::query("DELETE FROM `teams` WHERE id IN ({$ph})", $teamIds);
    }
}

// ---------------------------------------------------------------------------
// 0) 准备：清理残留 + 创建临时数据集
// ---------------------------------------------------------------------------
hr();
out('STEP 0  准备临时数据集');
cleanupTempData();
out('  已清理残留临时数据');

$pw = password_hash('secret123', PASSWORD_DEFAULT);
$date = '2026-08-09';

// 临时团队 A / B
Db::query('INSERT INTO `teams` (team_code, name, creator_id) VALUES (?, ?, ?)', ['TMPMGA0000000001', '合并测试团队A', 1]);
$teamA = (int) Db::fetch('SELECT LAST_INSERT_ID() AS id')['id'];
Db::query('INSERT INTO `teams` (team_code, name, creator_id) VALUES (?, ?, ?)', ['TMPMGB0000000001', '合并测试团队B', 1]);
$teamB = (int) Db::fetch('SELECT LAST_INSERT_ID() AS id')['id'];

// 临时用户：T(保留)、S1、S2
Db::query('INSERT INTO `users` (username, nickname, password_hash) VALUES (?, ?, ?)', ['tmp_target', '保留账号', $pw]);
$T = (int) Db::fetch('SELECT LAST_INSERT_ID() AS id')['id'];
Db::query('INSERT INTO `users` (username, nickname, password_hash) VALUES (?, ?, ?)', ['tmp_source1', '源账号1', $pw]);
$S1 = (int) Db::fetch('SELECT LAST_INSERT_ID() AS id')['id'];
Db::query('INSERT INTO `users` (username, nickname, password_hash) VALUES (?, ?, ?)', ['tmp_source2', '源账号2', null]);
$S2 = (int) Db::fetch('SELECT LAST_INSERT_ID() AS id')['id'];
out("  团队A=#{$teamA} 团队B=#{$teamB}；用户 T=#{$T} S1=#{$S1} S2=#{$S2}");

// 成员关系：
//   团队A：T=owner，S1=member   —— S1 在团队A 会与 T 冲突
//   团队B：S1=member，S2=member —— T 不在团队B，S1/S2 的关系应被迁移
Db::query('INSERT INTO `team_members` (team_id, user_id, role) VALUES (?, ?, ?)', [$teamA, $T, 'owner']);
Db::query('INSERT INTO `team_members` (team_id, user_id, role) VALUES (?, ?, ?)', [$teamA, $S1, 'member']);
Db::query('INSERT INTO `team_members` (team_id, user_id, role) VALUES (?, ?, ?)', [$teamB, $S1, 'member']);
Db::query('INSERT INTO `team_members` (team_id, user_id, role) VALUES (?, ?, ?)', [$teamB, $S2, 'member']);

// 签到记录（活动 ID 用 9001/9002/9003，避免与真实数据冲突）：
//   T  在 9001 有签到
//   S1 在 9001 有签到（与 T 冲突 → 应丢弃），在 9002 有签到（→ 应迁移）
//   S2 在 9003 有签到（→ 应迁移）
Db::query('INSERT INTO `checkins` (activity_id, user_id, team_id, checkin_date) VALUES (?, ?, ?, ?)', [9001, $T, $teamA, $date]);
Db::query('INSERT INTO `checkins` (activity_id, user_id, team_id, checkin_date) VALUES (?, ?, ?, ?)', [9001, $S1, $teamB, $date]);
Db::query('INSERT INTO `checkins` (activity_id, user_id, team_id, checkin_date) VALUES (?, ?, ?, ?)', [9002, $S1, $teamB, $date]);
Db::query('INSERT INTO `checkins` (activity_id, user_id, team_id, checkin_date) VALUES (?, ?, ?, ?)', [9003, $S2, $teamB, $date]);

// ---------------------------------------------------------------------------
// 1) 执行合并：将 S1、S2 合并到 T
// ---------------------------------------------------------------------------
hr();
out('STEP 1  执行合并  User::mergeInto(' . $T . ', [' . $S1 . ', ' . $S2 . '])');
$result = User::mergeInto($T, [$S1, $S2]);
out('  返回: ' . json_encode($result, JSON_UNESCAPED_UNICODE));

check('合并返回 success=true', $result['success'] === true);
check('合并统计 merged=2', (int) $result['merged'] === 2);
// 可迁移签到：S1 的 9002 + S2 的 9003 = 2（S1 的 9001 与 T 冲突被丢弃，不计入）
check('合并统计 moved_checkins=2', (int) $result['moved_checkins'] === 2);
// 成员关系计数为「实际通过 UPDATE 迁移的行数」，与处理顺序有关：
//   先合并 S1 时 T 获得团队B；再合并 S2 时其团队B 与 T 冲突而被丢弃，不计入。
//   因此这里统计的是「被成功迁移的成员关系行数」= S1 的团队B = 1。
check('合并统计 moved_memberships=1（S2 的团队B 因冲突被丢弃）', (int) $result['moved_memberships'] === 1);

// ---------------------------------------------------------------------------
// 2) 验证合并后的数据状态
// ---------------------------------------------------------------------------
hr();
out('STEP 2  验证合并后的数据状态');

// 源账号应已被删除
check('源账号 S1 已删除', Db::fetch('SELECT id FROM `users` WHERE id = ?', [$S1]) === null);
check('源账号 S2 已删除', Db::fetch('SELECT id FROM `users` WHERE id = ?', [$S2]) === null);

// T 的签到：应包含 9001(自己的)、9002(从 S1 迁移)、9003(从 S2 迁移)，共 3 条
$tCheckins = Db::fetchAll('SELECT activity_id FROM `checkins` WHERE user_id = ?', [$T]);
$actIds = array_map('intval', array_column($tCheckins, 'activity_id'));
sort($actIds);
check('T 的签到活动 = [9001, 9002, 9003]', $actIds === [9001, 9002, 9003]);

// S1 在 9001 的冲突签到应被丢弃：T 在 9001 只有 1 条
$cnt9001 = 0;
foreach ($tCheckins as $c) { if ((int) $c['activity_id'] === 9001) $cnt9001++; }
check('T 在 activity=9001 只有 1 条签到（S1 的冲突记录已丢弃）', $cnt9001 === 1);

// T 的团队归属：团队A(自己) + 团队B(从 S1/S2 迁移)，共 2 个团队
$tTeams = Db::fetchAll('SELECT team_id FROM `team_members` WHERE user_id = ?', [$T]);
$teamIds = array_map('intval', array_column($tTeams, 'team_id'));
sort($teamIds);
check('T 属于团队A + 团队B（共 2 个）', $teamIds === [$teamA, $teamB]);

// S1 / S2 不应再有任何成员关系
check('S1 已无成员关系', count(Db::fetchAll('SELECT team_id FROM `team_members` WHERE user_id = ?', [$S1])) === 0);
check('S2 已无成员关系', count(Db::fetchAll('SELECT team_id FROM `team_members` WHERE user_id = ?', [$S2])) === 0);

// 合并是幂等的：再次合并相同账号不应报错（源账号已不存在）
$reRun = User::mergeInto($T, [$S1, $S2]);
check('重复合并（源账号已删除）仍返回 success', $reRun['success'] === true);

// ---------------------------------------------------------------------------
// 3) 测试清空密码
// ---------------------------------------------------------------------------
hr();
out('STEP 3  测试清空密码  User::clearPassword(' . $T . ')');
$tBefore = User::findById($T);
check('清空前 T 有密码', !empty($tBefore['password_hash']));

$result = User::clearPassword($T);
out('  返回: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
check('清空密码返回 success=true', $result['success'] === true);

$tAfter = User::findById($T);
check('清空后 T 密码为空', empty($tAfter['password_hash']));
check('清空不存在用户返回 success=false', User::clearPassword(99999999)['success'] === false);

// 清空密码后，该用户应能仅用用户名匿名登录（username 存在 + 无密码）
$login = User::anonymousLogin('tmp_target', '');
check('清空密码后仅用户名可登录', $login['success'] === true);

// ---------------------------------------------------------------------------
// 4) 清理：删除所有临时数据
// ---------------------------------------------------------------------------
hr();
out('STEP 4  清理临时数据');
cleanupTempData();
check('临时用户已清理', count(Db::fetchAll('SELECT id FROM `users` WHERE username IN (?,?,?)', ['tmp_target', 'tmp_source1', 'tmp_source2'])) === 0);
check('临时团队已清理', count(Db::fetchAll('SELECT id FROM `teams` WHERE team_code IN (?,?)', ['TMPMGA0000000001', 'TMPMGB0000000001'])) === 0);

hr();
out("测试完成：{$pass} 通过，{$fail} 失败");
exit($fail > 0 ? 1 : 0);