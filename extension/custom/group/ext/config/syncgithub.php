<?php
/* 服务清单 GitHub 同步权限资源。 */
$config->group->package->syncGitHubProgram         = new stdclass();
$config->group->package->syncGitHubProgram->order  = 15;
$config->group->package->syncGitHubProgram->subset = 'program';
$config->group->package->syncGitHubProgram->privs  = array();
$config->group->package->syncGitHubProgram->privs['program-syncGitHub'] = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 35, 'depend' => array('program-browse'), 'recommend' => array());
