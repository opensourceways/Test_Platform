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
$lang->prodissue->manualRefresh = '手动刷新';

$lang->prodissue->id           = 'ID';
$lang->prodissue->title        = '标题';
$lang->prodissue->project      = '所属项目';
$lang->prodissue->severity     = '严重程度';
$lang->prodissue->severityAB   = '级别';
$lang->prodissue->status       = '状态';
$lang->prodissue->foundDate    = '发现时间';
$lang->prodissue->duration     = '持续时间';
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

/* 持续时间与超期提醒。 */
$lang->prodissue->durationUnit  = '天';
$lang->prodissue->remind        = '发送超期提醒';
$lang->prodissue->remindLink    = '查看现网问题详情';
$lang->prodissue->remindNoData  = '没有持续时间达到 %d 天且未解决的现网问题，无需发送提醒。';
$lang->prodissue->remindSubject = '【现网问题超期提醒】%s（已持续 %d 天）';
$lang->prodissue->remindBody    = '以下现网问题发现至今已持续 %d 天，当前状态为「%s」，请及时跟进处理：';
$lang->prodissue->remindResult  = '持续时间达到 %d 天的现网问题提醒执行完成：成功发送 %d 封邮件，跳过 %d 条。';

/* GitHub 同步。 */
$lang->prodissue->githubNoRepo      = '未配置需要同步的 GitHub 仓库，请在 prodissue 模块的 config.php 中设置 github->repos。';
$lang->prodissue->githubNoProject   = '未配置现网问题的默认项目，请在 prodissue 模块的 config.php 中设置 github->projectID。';
$lang->prodissue->githubNoToken     = '已配置 GitHub Projects 但未配置 Token，请在 prodissue 模块的 config.php 中设置 github->token。';
$lang->prodissue->githubSyncResult  = 'GitHub 同步完成：新增 %d 条，更新 %d 条，跳过 %d 条，失败 %d 条。';
$lang->prodissue->githubCronRemark  = '每日从 GitHub 同步带 bug 标签的 issue 到现网问题';
$lang->prodissue->githubCronCreated = '已创建 GitHub 同步定时任务：%s。';
$lang->prodissue->githubCronUpdated = '已更新 GitHub 同步定时任务：%s。';
$lang->prodissue->githubCronInvalid = '定时规则「%s」格式错误，应为 5 段 cron 表达式，例如 0 0 * * *。';
$lang->prodissue->githubRefreshing     = '正在同步 GitHub issue...';
$lang->prodissue->githubRefreshFailed  = '同步 GitHub issue 失败，请稍后重试。';
