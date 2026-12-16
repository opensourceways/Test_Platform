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
