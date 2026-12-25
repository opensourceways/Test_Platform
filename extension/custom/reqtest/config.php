<?php
/**
 * 需求提测模块配置。
 * Config of reqtest module.
 */
if(!defined('TABLE_REQTEST')) define('TABLE_REQTEST', '`' . $config->db->prefix . 'reqtest`');

/* GitHub 需求提测 issue 同步配置。token 为空时复用现网问题（prodissue）模块的 token。 */
$config->reqtest->github = new stdclass();
$config->reqtest->github->api   = 'https://api.github.com';
$config->reqtest->github->repo  = 'opensourceways/backlog';
$config->reqtest->github->label = 'need_itest';
$config->reqtest->github->token = '';
