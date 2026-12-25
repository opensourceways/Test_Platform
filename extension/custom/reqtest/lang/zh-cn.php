<?php
$lang->reqtest = new stdclass();

$lang->reqtest->common = '需求提测';
$lang->reqtest->index  = '浏览';
$lang->reqtest->browse = '需求提测列表';
$lang->reqtest->create = '新增需求提测';
$lang->reqtest->edit   = '编辑需求提测';
$lang->reqtest->delete = '删除';

$lang->reqtest->id         = 'ID';
$lang->reqtest->project    = '关联项目';
$lang->reqtest->issue      = '关联issue';
$lang->reqtest->title      = '需求标题';
$lang->reqtest->submitDate = '提测时间';
$lang->reqtest->finished   = '是否完成';
$lang->reqtest->finishDate = '完成时间';
$lang->reqtest->createdBy  = '创建人';
$lang->reqtest->createdDate = '创建时间';
$lang->reqtest->editedBy   = '最后修改人';
$lang->reqtest->editedDate = '修改时间';

$lang->reqtest->finishedList = array('0' => '否', '1' => '是');

/* 需求提测作为独立应用时的应用内菜单。 */
$lang->reqtest->menu = new stdclass();
$lang->reqtest->menu->browse = array('link' => "{$lang->reqtest->browse}|reqtest|browse|");

$lang->reqtest->menuOrder = array();
$lang->reqtest->menuOrder[5] = 'browse';

$lang->reqtest->all           = '全部';
$lang->reqtest->search        = '搜索';
$lang->reqtest->keyword       = '需求标题关键字';
$lang->reqtest->noData        = '暂无需求提测记录。';
$lang->reqtest->notFound      = '该需求提测记录不存在或已删除。';
$lang->reqtest->deleted       = '已删除';
$lang->reqtest->confirmDelete = '确认删除该需求提测记录？';

/* GitHub issue 同步。 */
$lang->reqtest->syncGitHub            = '同步需求提测 Issue';
$lang->reqtest->syncGitHubConfirm     = '确认从 GitHub 同步所有带 need_itest 标签的 open issue 吗？';
$lang->reqtest->syncGitHubResult      = 'GitHub issue 同步完成：新增 %d 条，跳过（已存在） %d 条。';
$lang->reqtest->syncGitHubFail        = '同步失败：%s';
$lang->reqtest->syncGitHubEmpty       = '没有需要同步的 issue。';
$lang->reqtest->syncGitHubCreatedList = '本次新增的 issue：';
