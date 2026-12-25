<?php
/* 需求提测（reqtest）权限资源语言项。 */
if(!isset($lang->resource))    $lang->resource    = new stdclass();
if(!isset($lang->moduleOrder)) $lang->moduleOrder = array();
if(!isset($lang->reqtest))     $lang->reqtest     = new stdclass();

$lang->moduleOrder[260] = 'reqtest';

$lang->resource->reqtest = new stdclass();
$lang->resource->reqtest->browse = 'browse';
$lang->resource->reqtest->create = 'create';
$lang->resource->reqtest->edit   = 'edit';
$lang->resource->reqtest->delete     = 'delete';
$lang->resource->reqtest->syncGitHub = 'syncGitHub';

$lang->reqtest->methodOrder[5]  = 'browse';
$lang->reqtest->methodOrder[10] = 'create';
$lang->reqtest->methodOrder[15] = 'edit';
$lang->reqtest->methodOrder[20] = 'delete';
$lang->reqtest->methodOrder[25] = 'syncGitHub';

$lang->group->package->browseReqtest = '浏览需求提测';
$lang->group->package->manageReqtest = '创建维护需求提测';
