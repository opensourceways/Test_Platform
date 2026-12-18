<?php
$lang->prodissue = new stdclass();

$lang->prodissue->common   = '现网问题';
$lang->prodissue->index    = '浏览';
$lang->prodissue->browse   = '现网问题列表';
$lang->prodissue->create   = '新增现网问题';
$lang->prodissue->edit     = '编辑现网问题';
$lang->prodissue->view     = '现网问题详情';
$lang->prodissue->delete   = '删除';
$lang->prodissue->export   = '导出';
$lang->prodissue->exportCsv = '导出 CSV';
$lang->prodissue->exportXls = '导出 Excel';

$lang->prodissue->id           = 'ID';
$lang->prodissue->title        = '标题';
$lang->prodissue->project      = '所属项目';
$lang->prodissue->severity     = '严重程度';
$lang->prodissue->severityAB   = '级别';
$lang->prodissue->status       = '状态';
$lang->prodissue->foundDate    = '发现时间';
$lang->prodissue->issue        = '关联issue';
$lang->prodissue->foundBy      = '发现人';
$lang->prodissue->environment  = '发现环境';
$lang->prodissue->rootCause    = '根因分析';
$lang->prodissue->solution     = '解决方案';
$lang->prodissue->prevention   = '后续规避';
$lang->prodissue->owner        = '负责人';
$lang->prodissue->closeDate    = '关闭时间';
$lang->prodissue->linkBug      = '关联 Bug ID';
$lang->prodissue->createdBy    = '创建人';
$lang->prodissue->createdDate  = '创建时间';
$lang->prodissue->editedBy     = '最后修改人';
$lang->prodissue->editedDate   = '修改时间';
$lang->prodissue->files        = '附件';

$lang->prodissue->severityList = array('fatal' => '致命', 'serious' => '严重', 'normal' => '一般', 'slight' => '轻微');
$lang->prodissue->statusList   = array('open' => '待处理', 'fixing' => '处理中', 'resolved' => '已解决', 'closed' => '已关闭');

/* 现网问题作为独立应用时的应用内菜单，避免复用“测试”应用的菜单。 */
$lang->prodissue->menu = new stdclass();
$lang->prodissue->menu->browse = array('link' => "{$lang->prodissue->browse}|prodissue|browse|");

$lang->prodissue->menuOrder = array();
$lang->prodissue->menuOrder[5] = 'browse';

$lang->prodissue->all       = '全部';
$lang->prodissue->search    = '搜索';
$lang->prodissue->keyword   = '标题关键字';
$lang->prodissue->tips      = '记录现网发现的问题、根因、解决方案与规避措施。';
$lang->prodissue->basicInfo = '基本信息';
$lang->prodissue->analysis  = '根因与改进';
$lang->prodissue->notFound  = '该现网问题不存在或已删除。';
$lang->prodissue->deleted   = '已删除';
$lang->prodissue->confirmDelete = '确认删除该现网问题？';
$lang->prodissue->noData    = '暂无现网问题记录。';
