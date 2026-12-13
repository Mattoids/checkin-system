-- 升级：新增管理端账号表admins，并创建默认管理员
-- 用法：mysql -u <user> -p <dbname> < migrations/002_create_admins.sql
-- 若已执行过 database.sql（含 admins 表），可跳过本脚本。
--
-- 默认管理员：username=admin / password=admin123
-- 出于安全考虑，部署后请立即在管理端「修改密码」中更换默认密码。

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

-- 默认管理员账号（bcrypt: admin123）。INSERT IGNORE 保证重复执行不会报错，
-- 也不会覆盖已修改过的密码。
INSERT IGNORE INTO `admins` (`username`, `password_hash`)
VALUES ('admin', '$2y$10$k8Fyep4e7MWBTNGBprwtJuqFZ6VL6Gqc/Glhv.qzEEOoSbO3Be/wi');