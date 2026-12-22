<?php
/**
 * OneID OIDC 单点登录默认配置。
 * Default config of OneID OIDC single sign-on.
 *
 * 环境相关的密钥等参数请写入 config/oidc.php（已被 git 忽略），本文件只保留默认值。
 * The environment related settings should be written into config/oidc.php, which is ignored by git.
 */
$config->oidc = new stdclass();
$config->oidc->enabled      = false;            // 是否启用 OneID 单点登录。
$config->oidc->baseURL      = '';               // OneID 服务地址，如 https://oneid.example.com。
$config->oidc->clientID     = '';               // OneID 分配的客户端 ID。
$config->oidc->clientSecret = '';               // OneID 分配的客户端密钥。
$config->oidc->redirectURI  = '';               // 回调地址，留空时按当前访问地址自动生成。
$config->oidc->scope        = 'openid profile email identities';  // 授权范围，email 取邮箱，identities 取关联的 GitHub 账号。
$config->oidc->force        = false;            // 是否强制跳转 OneID 登录，本地登录仍可通过 user-login?local=1 访问。
$config->oidc->stateTTL     = 600;              // 登录 state 的有效期，单位秒。
$config->oidc->autoCreate   = false;            // OneID 用户在禅道不存在时是否自动创建账号。
$config->oidc->defaultGroup = 0;                // 自动创建账号时加入的权限分组 ID，见 zt_group 表，0 表示不分组。

/* 加载本地配置，覆盖上面的默认值。Include the local config. */
$localOIDCConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'oidc.php';
if(file_exists($localOIDCConfig)) include $localOIDCConfig;
unset($localOIDCConfig);

/* 参数不完整时自动关闭单点登录，避免跳转到无法访问的地址。 */
if(empty($config->oidc->baseURL) || empty($config->oidc->clientID) || empty($config->oidc->clientSecret)) $config->oidc->enabled = false;

/* 未登录时可以访问的单点登录入口。Open methods of OIDC. */
$config->openMethods[] = 'oidc.authorize';
$config->openMethods[] = 'oidc.callback';
$config->openMethods[] = 'oidc.me';
