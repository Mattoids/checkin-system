CREATE DATABASE IF NOT EXISTS `checkin_system`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `checkin_system`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(64) DEFAULT NULL COMMENT '匿名用户名，唯一',
    `openid` VARCHAR(128) DEFAULT NULL COMMENT '微信 openid，允许为空（匿名用户）',
    `unionid` VARCHAR(128) DEFAULT NULL,
    `nickname` VARCHAR(64) NOT NULL DEFAULT '',
    `avatar` VARCHAR(512) NOT NULL DEFAULT '',
    `password_hash` VARCHAR(255) DEFAULT NULL COMMENT '可选密码',
    `remember_token_hash` VARCHAR(64) DEFAULT NULL COMMENT '「记住我」长期令牌的 SHA-256 哈希',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_users_username` (`username`),
    KEY `idx_users_openid` (`openid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teams` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `team_code` VARCHAR(16) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `creator_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_teams_code` (`team_code`),
    KEY `idx_teams_creator` (`creator_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `team_members` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `team_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `display_name` VARCHAR(64) DEFAULT NULL COMMENT '团队内显示名',
    `team_remark` VARCHAR(100) DEFAULT NULL COMMENT '团队名称备注（仅自己可见）',
    `role` ENUM('owner','admin','member') NOT NULL DEFAULT 'member',
    `joined_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_team_member` (`team_id`, `user_id`),
    KEY `idx_team_members_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `act_id` VARCHAR(16) NOT NULL,
    `title` VARCHAR(100) NOT NULL,
    `description` VARCHAR(500) NOT NULL DEFAULT '',
    `creator_id` INT UNSIGNED NOT NULL,
    `team_id` INT UNSIGNED DEFAULT NULL COMMENT 'NULL 表示全网活动',
    `batch_id` VARCHAR(32) DEFAULT NULL COMMENT '批量创建批次 ID',
    `batch_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `checkin_times` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 表示不限制次数',
    `checkin_mode` ENUM('once','daily') NOT NULL DEFAULT 'once',
    `start_time` DATETIME DEFAULT NULL,
    `end_time` DATETIME DEFAULT NULL,
    `visibility` ENUM('signed','owner') NOT NULL DEFAULT 'signed' COMMENT '签到记录可见范围：signed=已签到人员可见，owner=仅创建者可见',
    `is_default` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_activities_act_id` (`act_id`),
    KEY `idx_activities_team` (`team_id`),
    KEY `idx_activities_creator` (`creator_id`),
    KEY `idx_activities_default` (`team_id`, `is_default`),
    KEY `idx_activities_batch` (`batch_id`, `batch_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `checkins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `activity_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `team_id` INT UNSIGNED DEFAULT NULL,
    `checkin_date` DATE NOT NULL,
    `checkin_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_checkins_user_activity_date` (`activity_id`, `user_id`, `checkin_date`),
    KEY `idx_checkins_user` (`user_id`),
    KEY `idx_checkins_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_merges` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `source_activity_id` INT UNSIGNED NOT NULL,
    `target_activity_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_merge_target` (`target_activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_draws` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `activity_id` INT UNSIGNED NOT NULL,
    `draw_type` ENUM('user','number') NOT NULL DEFAULT 'user',
    `result` JSON NOT NULL COMMENT '中奖结果：user 类型存储 {user_id, nickname, team_nickname}；number 类型存储 {numbers: [...]}',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_activity_draws_activity` (`activity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(64) NOT NULL COMMENT '登录用户名，唯一',
    `password_hash` VARCHAR(255) NOT NULL COMMENT 'bcrypt 密码哈希',
    `last_login_at` DATETIME DEFAULT NULL COMMENT '最近登录时间',
    `last_login_ip` VARCHAR(45) DEFAULT NULL COMMENT '最近登录 IP（兼容 IPv6）',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 默认管理员账号（bcrypt: admin123），部署后请立即修改密码
INSERT IGNORE INTO `admins` (`username`, `password_hash`)
VALUES ('admin', '$2y$10$k8Fyep4e7MWBTNGBprwtJuqFZ6VL6Gqc/Glhv.qzEEOoSbO3Be/wi');
