<?php
/* 用户头像菜单“三方绑定”入口。 Label of third-party binding entry in user menu. */
$lang->thirdPartyBind = '三方绑定';

/* 在主导航增加“现网问题”入口。 Add prodissue to main nav. */
$lang->mainNav->prodissue = "<i class='icon icon-bug'></i> 现网问题|prodissue|browse|";
$lang->mainNav->menuOrder[32] = 'prodissue';

$lang->navGroup->prodissue = 'prodissue';

/* 在主导航增加“需求提测”入口。 Add reqtest to main nav. */
$lang->mainNav->reqtest = "<i class='icon icon-lightbulb'></i> 需求提测|reqtest|browse|";
$lang->mainNav->menuOrder[33] = 'reqtest';

$lang->navGroup->reqtest = 'reqtest';

/* 在主导航增加“开源社区”入口，位于“项目仓库”下方。 Add community below project. */
$lang->mainNav->community = "<i class='icon icon-globe'></i> 开源社区|community|browse|";
$lang->mainNav->menuOrder[22] = 'community';

$lang->navGroup->community = 'community';

/* 移除主导航“产品”入口，产品作为服务清单的附属数据展示。 Remove product from main nav. */
unset($lang->mainNav->product, $lang->mainNav->menuOrder[15]);

/* 快捷创建菜单移除“产品”，避免与“服务清单”重复。 Remove product from quick create menu. */
unset($lang->createIcons['product']);

/* 隐藏主导航“执行”和“DevOps”入口。 Hide execution and devops from main nav. */
unset($lang->mainNav->execution, $lang->mainNav->menuOrder[25]);
unset($lang->mainNav->devops, $lang->mainNav->menuOrder[35]);

/* 服务清单详情页中产品入口显示为“关联服务清单”。 Rename product menu of program to linked service list. */
$lang->program->menu->product = array('link' => "关联{$lang->productCommon}|program|product|programID=%s", 'alias' => 'view');
