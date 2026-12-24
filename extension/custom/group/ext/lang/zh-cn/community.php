<?php
/* 开源社区（community）权限资源语言项。 */
if(!isset($lang->resource))    $lang->resource    = new stdclass();
if(!isset($lang->moduleOrder)) $lang->moduleOrder = array();
if(!isset($lang->community))   $lang->community   = new stdclass();

$lang->moduleOrder[270] = 'community';

$lang->resource->community = new stdclass();
$lang->resource->community->browse           = 'browse';
$lang->resource->community->view             = 'view';
$lang->resource->community->ajaxGetByProject = 'ajaxGetByProject';
$lang->resource->community->create           = 'create';
$lang->resource->community->edit             = 'edit';
$lang->resource->community->delete           = 'delete';

$lang->community->methodOrder[5]  = 'browse';
$lang->community->methodOrder[10] = 'view';
$lang->community->methodOrder[15] = 'ajaxGetByProject';
$lang->community->methodOrder[20] = 'create';
$lang->community->methodOrder[25] = 'edit';
$lang->community->methodOrder[30] = 'delete';

$lang->group->package->browseCommunity = '浏览开源社区';
$lang->group->package->manageCommunity = '创建维护开源社区';
