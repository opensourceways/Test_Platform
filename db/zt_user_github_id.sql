-- zt_user 表新增 github_id 字段，存放 OneID 三方绑定的 GitHub 用户名。
-- Add github_id column to zt_user for the GitHub username bound via OneID.

-- 本地 MariaDB 可直接执行（支持 IF NOT EXISTS，可重复执行）。
-- 线上 MySQL 不支持 ADD COLUMN IF NOT EXISTS，请先执行以下查询确认列不存在，再手工执行 ALTER（去掉 IF NOT EXISTS）：
-- SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'zentao' AND TABLE_NAME = 'zt_user' AND COLUMN_NAME = 'github_id';
ALTER TABLE `zt_user` ADD COLUMN IF NOT EXISTS `github_id` varchar(64) NOT NULL DEFAULT '' COMMENT 'GitHub 用户名（OneID 三方绑定同步）';
