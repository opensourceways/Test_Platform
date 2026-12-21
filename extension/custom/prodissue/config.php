<?php
/**
 * 现网问题模块配置。
 * Config of prodissue module.
 */
if(!defined('TABLE_PROD_ISSUE')) define('TABLE_PROD_ISSUE', '`' . $config->db->prefix . 'prodissue`');

$config->prodissue = new stdclass();
$config->prodissue->editor = new stdclass();
$config->prodissue->editor->create = array('id' => 'rootCause,solution,prevention', 'tools' => 'simple');
$config->prodissue->editor->edit   = array('id' => 'rootCause,solution,prevention', 'tools' => 'simple');

/* 持续时间达到该天数后向负责人发送提醒邮件。 */
$config->prodissue->remindDays = 3;

/* 从 GitHub 同步带指定标签的 issue 到现网问题。 */
$config->prodissue->github = new stdclass();
$config->prodissue->github->api           = 'https://api.github.com';  // GitHub API 地址，GitHub Enterprise 可改为 https://域名/api/v3。
$config->prodissue->github->token         = '';                        // GitHub Token，读取 GitHub Projects 状态时必须配置。
$config->prodissue->github->label         = 'bug';                     // 只同步带该标签的 issue。
$config->prodissue->github->repos         = array();                   // 需要同步的仓库，支持 owner/repo 或仓库 issues 地址，如 array('opensourceways/backlog')。
$config->prodissue->github->projectID     = 0;                         // 回填的现网问题归属的禅道项目 ID。
$config->prodissue->github->projectOwner  = '';                        // GitHub Projects 的 owner（组织或用户），留空则按 issue 开关状态回填。
$config->prodissue->github->projectNumber = 0;                         // GitHub Projects 的编号。
$config->prodissue->github->statusField   = 'Status';                  // Projects 中表示状态的单选字段名称。
$config->prodissue->github->statusMap     = array('todo' => 'open', 'inprogress' => 'fixing', 'inreview' => 'fixing', 'done' => 'resolved');
$config->prodissue->github->userMap       = array();                   // GitHub 账号 => 禅道账号，未配置时按同名匹配。
$config->prodissue->github->importer      = 'system';                  // 同步数据的创建人/修改人。
$config->prodissue->github->cron          = '0 0 * * *';               // 同步定时规则（5 段 cron 表达式），默认每天 0 点。
