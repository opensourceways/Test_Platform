<?php
/* 现网问题（prodissue）权限资源。 */
$config->group->subset->prodissue = new stdclass();
$config->group->subset->prodissue->order = 700;
$config->group->subset->prodissue->nav   = 'prodissue';

$config->group->package->browseProdissue = new stdclass();
$config->group->package->browseProdissue->order  = 5;
$config->group->package->browseProdissue->subset = 'prodissue';
$config->group->package->browseProdissue->privs  = array();
$config->group->package->browseProdissue->privs['prodissue-browse'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 5,  'depend' => array(), 'recommend' => array('prodissue-view', 'prodissue-export'));
$config->group->package->browseProdissue->privs['prodissue-view']   = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 10, 'depend' => array('prodissue-browse'), 'recommend' => array());
$config->group->package->browseProdissue->privs['prodissue-export'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 15, 'depend' => array('prodissue-browse'), 'recommend' => array());

$config->group->package->manageProdissue = new stdclass();
$config->group->package->manageProdissue->order  = 10;
$config->group->package->manageProdissue->subset = 'prodissue';
$config->group->package->manageProdissue->privs  = array();
$config->group->package->manageProdissue->privs['prodissue-create'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 5,  'depend' => array('prodissue-browse'), 'recommend' => array('prodissue-edit'));
$config->group->package->manageProdissue->privs['prodissue-edit']   = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 10, 'depend' => array('prodissue-view'), 'recommend' => array());
$config->group->package->manageProdissue->privs['prodissue-delete'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 15, 'depend' => array('prodissue-browse'), 'recommend' => array());
