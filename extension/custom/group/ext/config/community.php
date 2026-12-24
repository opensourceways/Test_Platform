<?php
/* 开源社区（community）权限资源。 */
$config->group->subset->community = new stdclass();
$config->group->subset->community->order = 720;
$config->group->subset->community->nav   = 'community';

$config->group->package->browseCommunity = new stdclass();
$config->group->package->browseCommunity->order  = 5;
$config->group->package->browseCommunity->subset = 'community';
$config->group->package->browseCommunity->privs  = array();
$config->group->package->browseCommunity->privs['community-browse']           = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 5,  'depend' => array(), 'recommend' => array());
$config->group->package->browseCommunity->privs['community-view']             = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 10, 'depend' => array('community-browse'), 'recommend' => array());
$config->group->package->browseCommunity->privs['community-ajaxGetByProject'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 15, 'depend' => array('community-browse'), 'recommend' => array());

$config->group->package->manageCommunity = new stdclass();
$config->group->package->manageCommunity->order  = 10;
$config->group->package->manageCommunity->subset = 'community';
$config->group->package->manageCommunity->privs  = array();
$config->group->package->manageCommunity->privs['community-create'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 5,  'depend' => array('community-browse'), 'recommend' => array('community-edit'));
$config->group->package->manageCommunity->privs['community-edit']   = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 10, 'depend' => array('community-browse'), 'recommend' => array());
$config->group->package->manageCommunity->privs['community-delete'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 15, 'depend' => array('community-browse'), 'recommend' => array());
