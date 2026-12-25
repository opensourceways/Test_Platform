<?php
/* 需求提测（reqtest）权限资源。 */
$config->group->subset->reqtest = new stdclass();
$config->group->subset->reqtest->order = 710;
$config->group->subset->reqtest->nav   = 'reqtest';

$config->group->package->browseReqtest = new stdclass();
$config->group->package->browseReqtest->order  = 5;
$config->group->package->browseReqtest->subset = 'reqtest';
$config->group->package->browseReqtest->privs  = array();
$config->group->package->browseReqtest->privs['reqtest-browse'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 5, 'depend' => array(), 'recommend' => array());

$config->group->package->manageReqtest = new stdclass();
$config->group->package->manageReqtest->order  = 10;
$config->group->package->manageReqtest->subset = 'reqtest';
$config->group->package->manageReqtest->privs  = array();
$config->group->package->manageReqtest->privs['reqtest-create'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 5,  'depend' => array('reqtest-browse'), 'recommend' => array('reqtest-edit'));
$config->group->package->manageReqtest->privs['reqtest-edit']   = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 10, 'depend' => array('reqtest-browse'), 'recommend' => array());
$config->group->package->manageReqtest->privs['reqtest-delete']     = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 15, 'depend' => array('reqtest-browse'), 'recommend' => array());
$config->group->package->manageReqtest->privs['reqtest-syncGitHub'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 20, 'depend' => array('reqtest-browse'), 'recommend' => array());
