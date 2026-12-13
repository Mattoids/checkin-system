-- 升级：为「记住我」长期登录令牌增加哈希字段
-- 用法：mysql -u <user> -p <dbname> < migrations/001_add_remember_token.sql
-- 若已执行过 database.sql（含该字段），可跳过本脚本。

ALTER TABLE `users`
    ADD COLUMN `remember_token_hash` VARCHAR(64) DEFAULT NULL
    COMMENT '「记住我」长期令牌的 SHA-256 哈希'
    AFTER `password_hash`;
