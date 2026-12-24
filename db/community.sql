-- 开源社区模块建表脚本，可重复执行。
-- Community module schema, idempotent.

CREATE TABLE IF NOT EXISTS `zt_community` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '',
  `desc` text DEFAULT NULL,
  `createdBy` varchar(30) NOT NULL DEFAULT '',
  `createdDate` datetime DEFAULT NULL,
  `editedBy` varchar(30) NOT NULL DEFAULT '',
  `editedDate` datetime DEFAULT NULL,
  `deleted` tinyint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `zt_communityproject` (
  `community` int unsigned NOT NULL DEFAULT '0',
  `project` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`community`,`project`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- zt_bug 增加开源社区字段。MariaDB 支持 ADD COLUMN IF NOT EXISTS，可重复执行。
-- 若其他数据库不支持该语法，请先确认字段不存在后再手动执行：
-- ALTER TABLE `zt_bug` ADD COLUMN `community` int unsigned NOT NULL DEFAULT 0 AFTER `project`;
ALTER TABLE `zt_bug` ADD COLUMN IF NOT EXISTS `community` int unsigned NOT NULL DEFAULT '0' AFTER `project`;
