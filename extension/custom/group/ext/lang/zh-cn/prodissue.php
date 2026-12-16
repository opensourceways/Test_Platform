<?php
/* 现网问题（prodissue）权限资源语言项。 */
if(!isset($lang->resource))    $lang->resource    = new stdclass();
if(!isset($lang->moduleOrder)) $lang->moduleOrder = array();
if(!isset($lang->prodissue))   $lang->prodissue   = new stdclass();

$lang->moduleOrder[255] = 'prodissue';

$lang->resource->prodissue = new stdclass();
$lang->resource->prodissue->browse = 'browse';
$lang->resource->prodissue->view   = 'view';
$lang->resource->prodissue->create = 'create';
$lang->resource->prodissue->edit   = 'edit';
$lang->resource->prodissue->delete = 'delete';
$lang->resource->prodissue->export = 'export';

$lang->prodissue->methodOrder[5]  = 'browse';
$lang->prodissue->methodOrder[10] = 'view';
$lang->prodissue->methodOrder[15] = 'create';
$lang->prodissue->methodOrder[20] = 'edit';
$lang->prodissue->methodOrder[25] = 'delete';
$lang->prodissue->methodOrder[30] = 'export';

$lang->group->package->browseProdissue = '浏览现网问题';
$lang->group->package->manageProdissue = '创建维护现网问题';
