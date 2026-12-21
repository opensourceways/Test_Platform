-- OneID 单点登录 state 表。
-- 新安装由 db/zentao.sql 建库，已有环境的库需手动执行本脚本；首次登录时程序也会自动建表。
CREATE TABLE IF NOT EXISTS `zt_oidc_state`
(
    `state`       char(64)     NOT NULL,
    `redirect`    varchar(255) NOT NULL DEFAULT '',
    `createdDate` datetime     DEFAULT NULL,
    PRIMARY KEY (`state`),
    KEY `createdDate` (`createdDate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
