<?php
/**
 * OneID 单点登录语言项。
 * Lang of oidc module.
 */
$lang->oidc = new stdclass();
$lang->oidc->loginWithOneID = 'OneID 单点登录';
$lang->oidc->loginFailed    = 'OneID 单点登录失败';
$lang->oidc->backToLogin    = '返回登录页';
$lang->oidc->stateExpired   = '登录会话已过期，请重新登录。';
$lang->oidc->stateError     = '登录初始化失败，请重试。';
$lang->oidc->codeMissing    = '登录参数缺失，请重新登录。';
$lang->oidc->tokenError     = '登录失败：无法获取 OneID 访问令牌。';
$lang->oidc->tokenMessage  = '登录失败：OneID 返回错误 %s。';
$lang->oidc->userError      = '登录失败：无法获取 OneID 用户信息。';
$lang->oidc->noAccount      = 'OneID 账号 %s 未关联禅道账号，请联系管理员。';
$lang->oidc->createFailed   = '无法为 OneID 账号 %s 自动创建禅道账号，请联系管理员。';
$lang->oidc->purgeNoPriv    = '只有管理员可以物理删除账号。';
$lang->oidc->purgeNoAccount = '请指定要删除的账号。';
$lang->oidc->purgeSelf      = '不能物理删除当前登录的账号。';
$lang->oidc->purgeNotFound  = '账号 %s 不存在。';
$lang->oidc->purgeAdmin     = '账号 %s 是系统管理员，不能物理删除。';
$lang->oidc->purgeSuccess   = '已物理删除账号 %s 及其关联数据。';
