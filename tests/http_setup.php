<?php
/**
 * HTTP 端到端测试的数据准备脚本。
 * 创建临时用户、团队、团队成员关系、签到记录，供 HTTP 层测试使用。
 * 用法：php tests/http_setup.php [setup|teardown|dump]
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Db;

$action = $argv[1] ?? 'setup';

/**
 * 清理所有以 tmp_http_ 开头的临时数据。
 */
function cleanup(): void
{
    Db::query('DELETE c FROM `checkins` c INNER JOIN `users` u ON u.`id` = c.`user_id` WHERE u.`username` LIKE "tmp_http_%"');
    Db::query('DELETE tm FROM `team_members` tm INNER JOIN `users` u ON u.`id` = tm.`user_id` WHERE u.`username` LIKE "tmp_http_%"');
    Db::query('DELETE tm FROM `team_members` tm INNER JOIN `teams` t ON t.`id` = tm.`team_id` WHERE t.`team_code` LIKE "TMPHTTP%"');
    Db::query('DELETE FROM `users` WHERE `username` LIKE "tmp_http_%"');
    Db::query('DELETE FROM `teams` WHERE `team_code` LIKE "TMPHTTP%"');
}

if ($action === 'teardown') {
    cleanup();
    echo "临时数据已清理\n";
    exit(0);
}

if ($action === 'dump') {
    echo "=== 临时用户 ===\n";
    foreach (Db::fetchAll('SELECT id, username, nickname, password_hash IS NOT NULL AS has_pw FROM users WHERE username LIKE "tmp_http_%" ORDER BY id') as $u) {
        printf("  #%d %s (pw=%s)\n", $u['id'], $u['username'], $u['has_pw'] ? 'Y' : 'N');
    }
    echo "=== 临时团队 ===\n";
    foreach (Db::fetchAll('SELECT id, team_code, name FROM teams WHERE team_code LIKE "TMPHTTP%" ORDER BY id') as $t) {
        printf("  #%d [%s] %s\n", $t['id'], $t['team_code'], $t['name']);
    }
    echo "=== 临时成员关系 ===\n";
    foreach (Db::fetchAll('SELECT tm.id, tm.team_id, tm.user_id, tm.role, tm.display_name FROM team_members tm INNER JOIN users u ON u.id = tm.user_id WHERE u.username LIKE "tmp_http_%" ORDER BY tm.id') as $m) {
        printf("  #%d team=%d user=%d role=%s\n", $m['id'], $m['team_id'], $m['user_id'], $m['role']);
    }
    echo "=== 临时签到 ===\n";
    foreach (Db::fetchAll('SELECT c.id, c.activity_id, c.user_id, c.checkin_date FROM checkins c INNER JOIN users u ON u.id = c.user_id WHERE u.username LIKE "tmp_http_%" ORDER BY c.id') as $c) {
        printf("  #%d activity=%d user=%d date=%s\n", $c['id'], $c['activity_id'], $c['user_id'], $c['checkin_date']);
    }
    exit(0);
}

// ---------------------------------------------------------------------------
// setup：创建一整套测试数据
// ---------------------------------------------------------------------------

$pw = password_hash('secret123', PASSWORD_DEFAULT);

// 1. 创建两个临时团队
Db::query('INSERT INTO `teams` (`team_code`, `name`, `creator_id`, `created_at`, `updated_at`) VALUES ("TMPHTTP01", "HTTP测试团队A", 0, NOW(), NOW())');
Db::query('INSERT INTO `teams` (`team_code`, `name`, `creator_id`, `created_at`, `updated_at`) VALUES ("TMPHTTP02", "HTTP测试团队B", 0, NOW(), NOW())');

$teamA = (int) Db::fetch('SELECT `id` FROM `teams` WHERE `team_code` = "TMPHTTP01"')['id'];
$teamB = (int) Db::fetch('SELECT `id` FROM `teams` WHERE `team_code` = "TMPHTTP02"')['id'];

// 2. 创建三个临时用户
//    T  = 保留账号（target）
//    S1 = 被合并账号，与 T 在同一团队（冲突）+ 有独立签到
//    S2 = 被合并账号，仅与 S1 同团队（独立数据）
Db::query('INSERT INTO `users` (`username`, `password_hash`, `nickname`, `created_at`, `updated_at`) VALUES ("tmp_http_target", ?, "HTTP保留账号", NOW(), NOW())', [$pw]);
Db::query('INSERT INTO `users` (`username`, `password_hash`, `nickname`, `created_at`, `updated_at`) VALUES ("tmp_http_s1", ?, "HTTP合并账号1", NOW(), NOW())', [$pw]);
Db::query('INSERT INTO `users` (`username`, `password_hash`, `nickname`, `created_at`, `updated_at`) VALUES ("tmp_http_s2", ?, "HTTP合并账号2", NOW(), NOW())', [$pw]);

$uidT = (int) Db::fetch('SELECT `id` FROM `users` WHERE `username` = "tmp_http_target"')['id'];
$uidS1 = (int) Db::fetch('SELECT `id` FROM `users` WHERE `username` = "tmp_http_s1"')['id'];
$uidS2 = (int) Db::fetch('SELECT `id` FROM `users` WHERE `username` = "tmp_http_s2"')['id'];

// 3. 建立团队归属
//    T 和 S1 都在团队A（制造归属冲突）
//    S2 在团队B（独立归属，测试转移）
Db::query('INSERT INTO `team_members` (`team_id`, `user_id`, `role`, `display_name`, `joined_at`) VALUES (?, ?, "member", "", NOW())', [$teamA, $uidT]);
Db::query('INSERT INTO `team_members` (`team_id`, `user_id`, `role`, `display_name`, `joined_at`) VALUES (?, ?, "member", "", NOW())', [$teamA, $uidS1]);
Db::query('INSERT INTO `team_members` (`team_id`, `user_id`, `role`, `display_name`, `joined_at`) VALUES (?, ?, "member", "", NOW())', [$teamB, $uidS2]);

// 4. 创建测试活动与签到记录
//    活动A：T 和 S1 都打卡（制造签到冲突）
//    活动B：T 单独打卡；S2 单独打卡（测试转移）
Db::query('INSERT INTO `activities` (`act_id`, `title`, `description`, `creator_id`, `checkin_times`, `checkin_mode`, `start_time`, `end_time`, `visibility`, `created_at`, `updated_at`) VALUES ("ACTT0001", "HTTP测试活动A", "合并测试", 0, 0, "daily", NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), "signed", NOW(), NOW())');
Db::query('INSERT INTO `activities` (`act_id`, `title`, `description`, `creator_id`, `checkin_times`, `checkin_mode`, `start_time`, `end_time`, `visibility`, `created_at`, `updated_at`) VALUES ("ACTT0002", "HTTP测试活动B", "合并测试", 0, 0, "daily", NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), "signed", NOW(), NOW())');

$actA = (int) Db::fetch('SELECT `id` FROM `activities` WHERE `act_id` = "ACTT0001"')['id'];
$actB = (int) Db::fetch('SELECT `id` FROM `activities` WHERE `act_id` = "ACTT0002"')['id'];

// T 的活动A签到（保留账号，作为冲突基准）
Db::query('INSERT INTO `checkins` (`activity_id`, `user_id`, `team_id`, `checkin_date`, `checkin_at`) VALUES (?, ?, ?, CURDATE(), NOW())', [$actA, $uidT, $teamA]);
// S1 的活动A签到（与 T 冲突，合并时应被丢弃）
Db::query('INSERT INTO `checkins` (`activity_id`, `user_id`, `team_id`, `checkin_date`, `checkin_at`) VALUES (?, ?, ?, CURDATE(), NOW())', [$actA, $uidS1, $teamA]);
// S1 的活动B签到（独立数据，合并时应转移给 T）
Db::query('INSERT INTO `checkins` (`activity_id`, `user_id`, `team_id`, `checkin_date`, `checkin_at`) VALUES (?, ?, ?, CURDATE(), NOW())', [$actB, $uidS1, $teamA]);
// S2 的活动B签到（独立数据，合并时应转移给 T）
Db::query('INSERT INTO `checkins` (`activity_id`, `user_id`, `team_id`, `checkin_date`, `checkin_at`) VALUES (?, ?, ?, CURDATE(), NOW())', [$actB, $uidS2, $teamB]);

echo "测试数据已创建\n";
echo "  团队A=#{$teamA}  团队B=#{$teamB}\n";
echo "  T=#{$uidT}  S1=#{$uidS1}  S2=#{$uidS2}\n";
echo "  活动A=#{$actA}  活动B=#{$actB}\n";