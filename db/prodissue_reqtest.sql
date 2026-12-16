-- 现网问题（prodissue）与需求提测（reqtest）模块建表脚本
-- 说明：db/zentao.sql 中的建表语句只在全新安装时执行，已有库升级时请手动执行本脚本。
-- 执行方式：mysql -u<user> -p <dbname> < db/prodissue_reqtest.sql
-- 脚本可重复执行（IF NOT EXISTS）。

CREATE TABLE IF NOT EXISTS `zt_prodissue` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `project` int unsigned NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL DEFAULT '',
  `severity` varchar(30) NOT NULL DEFAULT 'normal',
  `status` varchar(30) NOT NULL DEFAULT 'open',
  `foundDate` date DEFAULT NULL,
  `issue` varchar(100) NOT NULL DEFAULT '',
  `foundBy` varchar(30) NOT NULL DEFAULT '',
  `environment` varchar(255) NOT NULL DEFAULT '',
  `rootCause` text DEFAULT NULL,
  `solution` text DEFAULT NULL,
  `prevention` text DEFAULT NULL,
  `owner` varchar(30) NOT NULL DEFAULT '',
  `closeDate` date DEFAULT NULL,
  `linkBug` int unsigned NOT NULL DEFAULT 0,
  `createdBy` varchar(30) NOT NULL DEFAULT '',
  `createdDate` datetime DEFAULT NULL,
  `editedBy` varchar(30) NOT NULL DEFAULT '',
  `editedDate` datetime DEFAULT NULL,
  `deleted` tinyint unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `project` (`project`),
  KEY `status` (`status`),
  KEY `foundDate` (`foundDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `zt_reqtest` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `project` int unsigned NOT NULL DEFAULT 0,
  `issue` varchar(100) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `submitDate` date DEFAULT NULL,
  `finished` enum('0','1') NOT NULL DEFAULT '0',
  `finishDate` date DEFAULT NULL,
  `createdBy` varchar(30) NOT NULL DEFAULT '',
  `createdDate` datetime DEFAULT NULL,
  `editedBy` varchar(30) NOT NULL DEFAULT '',
  `editedDate` datetime DEFAULT NULL,
  `deleted` tinyint unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `project` (`project`),
  KEY `submitDate` (`submitDate`),
  KEY `finished` (`finished`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
