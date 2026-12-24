<?php
/**
 * 开源社区模块配置。
 * Config of community module.
 */
if(!defined('TABLE_COMMUNITY')) define('TABLE_COMMUNITY', '`' . $config->db->prefix . 'community`');
if(!defined('TABLE_COMMUNITYPROJECT')) define('TABLE_COMMUNITYPROJECT', '`' . $config->db->prefix . 'communityproject`');
