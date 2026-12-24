<?php
$lang->community = new stdclass();

$lang->community->common = '开源社区';
$lang->community->index  = '浏览';
$lang->community->browse = '开源社区列表';
$lang->community->create = '新增开源社区';
$lang->community->edit   = '编辑开源社区';
$lang->community->view   = '开源社区详情';
$lang->community->delete = '删除';

$lang->community->id          = 'ID';
$lang->community->name        = '社区名称';
$lang->community->desc        = '社区描述';
$lang->community->projects    = '关联项目仓库';
$lang->community->program     = '所属服务清单';
$lang->community->createdBy   = '创建人';
$lang->community->createdDate = '创建时间';
$lang->community->editedBy    = '最后修改人';
$lang->community->editedDate  = '修改时间';

$lang->community->noProgram = '未关联服务清单';

/* 开源社区作为独立应用时的应用内菜单。 */
$lang->community->menu = new stdclass();
$lang->community->menu->browse = array('link' => "{$lang->community->browse}|community|browse|");

$lang->community->menuOrder = array();
$lang->community->menuOrder[5] = 'browse';

$lang->community->all           = '全部';
$lang->community->search        = '搜索';
$lang->community->keyword       = '社区名称关键字';
$lang->community->noData        = '暂无开源社区。';
$lang->community->notFound      = '该开源社区不存在或已删除。';
$lang->community->deleted       = '已删除';
$lang->community->confirmDelete = '确认删除该开源社区？';
$lang->community->noProject     = '暂无可关联的项目仓库。';
$lang->community->nameEmpty     = '社区名称不能为空。';
