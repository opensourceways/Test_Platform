<?php
/* 开源社区（community）：将开源社区字段纳入 Bug 创建与编辑表单配置。 */
$config->bug->form->create['community'] = array('required' => false, 'type' => 'int', 'default' => 0);
$config->bug->form->edit['community']   = array('required' => false, 'type' => 'int', 'default' => 0);
