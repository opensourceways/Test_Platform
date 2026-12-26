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
$config->oidc->autoCreate   = null;             // OneID 用户在禅道不存在时是否自动创建账号，未配置时默认自动创建。
$config->oidc->defaultGroup = null;             // 自动创建账号时加入的权限分组 ID，见 zt_group 表，未配置时默认加入 Dev(2)，0 表示不分组。
$config->oidc->defaultPassword = 'Huawei@123';  // 自动创建账号时使用的统一默认密码。
$config->oidc->workbenchUrl    = '/zh/my';      // OneID Workbench 三方绑定入口地址（经 nginx 反代的路径），置空则隐藏用户菜单中的“三方绑定”入口。

/* 密钥相关参数优先读环境变量，其次读 Vault Agent 挂载的密钥文件，避免把密钥写入仓库；已显式配置的字段不覆盖。 */
$oidcSecretValues = array();
$oidcSecretFile   = (string)getenv('OIDC_SECRET_FILE');
if($oidcSecretFile === '')
{
    /* 依次尝试项目内的 vault 目录（本地调试）与容器挂载点（线上 Vault Agent）。 */
    foreach(array(dirname(__DIR__, 2) . '/vault/secrets/config', '/vault/secrets/config') as $oidcSecretCandidate)
    {
        if(is_file($oidcSecretCandidate)) { $oidcSecretFile = $oidcSecretCandidate; break; }
    }
}
if($oidcSecretFile !== '' && is_readable($oidcSecretFile))
{
    $oidcSecret = trim((string)file_get_contents($oidcSecretFile));
    if($oidcSecret !== '')
    {
        if($oidcSecret[0] === '{')
        {
            $oidcJson = json_decode($oidcSecret, true);
            if(is_array($oidcJson))
            {
                $oidcSources = array($oidcJson);
                if(!empty($oidcJson['data']) && is_array($oidcJson['data'])) $oidcSources[] = $oidcJson['data'];
                if(!empty($oidcJson['data']['data']) && is_array($oidcJson['data']['data'])) $oidcSources[] = $oidcJson['data']['data'];

                foreach($oidcSources as $oidcSource)
                {
                    foreach($oidcSource as $oidcKey => $oidcValue)
                    {
                        if(is_string($oidcValue) || is_numeric($oidcValue)) $oidcSecretValues[strtoupper((string)$oidcKey)] = trim((string)$oidcValue);
                    }
                }
            }
        }
        else
        {
            foreach(explode("\n", str_replace("\r", '', $oidcSecret)) as $oidcLine)
            {
                $oidcLine = trim($oidcLine);
                if($oidcLine === '' || $oidcLine[0] === '#') continue;
                if(stripos($oidcLine, 'export ') === 0) $oidcLine = trim(substr($oidcLine, 7));
                if(!preg_match('/^[\'"]?([A-Za-z_][A-Za-z0-9_]*)[\'"]?\s*[:=]\s*(.*)$/', $oidcLine, $oidcMatches)) continue;

                $oidcValue = trim($oidcMatches[2]);
                if(strlen($oidcValue) >= 2 && (($oidcValue[0] === '"' && substr($oidcValue, -1) === '"') || ($oidcValue[0] === "'" && substr($oidcValue, -1) === "'"))) $oidcValue = substr($oidcValue, 1, -1);

                $oidcSecretValues[strtoupper($oidcMatches[1])] = $oidcValue;
            }
        }
    }
}

$oidcSecretMap = array
(
    'baseURL'      => array('OIDC_BASE_URL', 'ONEID_BASE_URL', 'BASE_URL', 'OIDC_BASEURL', 'ONEID_BASEURL', 'BASEURL'),
    'clientID'     => array('OIDC_CLIENT_ID', 'ONEID_CLIENT_ID', 'CLIENT_ID', 'OIDC_CLIENTID', 'ONEID_CLIENTID', 'CLIENTID'),
    'clientSecret' => array('OIDC_CLIENT_SECRET', 'ONEID_CLIENT_SECRET', 'CLIENT_SECRET', 'OIDC_CLIENTSECRET', 'ONEID_CLIENTSECRET', 'CLIENTSECRET'),
    'redirectURI'  => array('OIDC_REDIRECT_URI', 'ONEID_REDIRECT_URI', 'REDIRECT_URI', 'OIDC_REDIRECTURI', 'ONEID_REDIRECTURI', 'REDIRECTURI'),
    'defaultGroup' => array('OIDC_DEFAULT_GROUP', 'ONEID_DEFAULT_GROUP', 'DEFAULT_GROUP', 'OIDC_DEFAULTGROUP', 'ONEID_DEFAULTGROUP', 'DEFAULTGROUP'),
    'autoCreate'   => array('OIDC_AUTO_CREATE', 'ONEID_AUTO_CREATE', 'AUTO_CREATE', 'OIDC_AUTOCREATE', 'ONEID_AUTOCREATE', 'AUTOCREATE'),
);
foreach($oidcSecretMap as $oidcProp => $oidcKeys)
{
    if(!empty($config->oidc->$oidcProp)) continue;
    foreach($oidcKeys as $oidcKey)
    {
        $oidcEnvValue = getenv($oidcKey);
        if(is_string($oidcEnvValue) && trim($oidcEnvValue) !== '') $config->oidc->$oidcProp = trim($oidcEnvValue);
        elseif(!empty($oidcSecretValues[$oidcKey])) $config->oidc->$oidcProp = $oidcSecretValues[$oidcKey];
        if(!empty($config->oidc->$oidcProp)) break;
    }
    if($oidcProp === 'defaultGroup' && $config->oidc->defaultGroup !== null) $config->oidc->defaultGroup = (int)$config->oidc->defaultGroup;
    if($oidcProp === 'autoCreate' && $config->oidc->autoCreate !== null && !is_bool($config->oidc->autoCreate)) $config->oidc->autoCreate = filter_var($config->oidc->autoCreate, FILTER_VALIDATE_BOOLEAN);
}
unset($oidcSecretValues, $oidcSecretFile, $oidcSecretCandidate, $oidcSecret, $oidcJson, $oidcSources, $oidcSource, $oidcKey, $oidcValue, $oidcLine, $oidcMatches, $oidcSecretMap, $oidcProp, $oidcKeys, $oidcEnvValue);

/* 密钥参数齐全时自动启用单点登录。 */
if(!$config->oidc->enabled && !empty($config->oidc->baseURL) && !empty($config->oidc->clientID) && !empty($config->oidc->clientSecret)) $config->oidc->enabled = true;

/* 加载本地配置，覆盖上面的默认值。Include the local config. */
$localOIDCConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'oidc.php';
if(file_exists($localOIDCConfig)) include $localOIDCConfig;
unset($localOIDCConfig);

/* 未显式配置时的默认值：自动创建账号，并加入 Dev 分组，避免新用户登录后没有任何权限。 */
/* Defaults when not configured: create the account and join the Dev group. */
if($config->oidc->autoCreate === null)   $config->oidc->autoCreate   = true;
if($config->oidc->defaultGroup === null) $config->oidc->defaultGroup = 2;

/* 参数不完整时自动关闭单点登录，避免跳转到无法访问的地址。 */
if(empty($config->oidc->baseURL) || empty($config->oidc->clientID) || empty($config->oidc->clientSecret)) $config->oidc->enabled = false;

/* 未登录时可以访问的单点登录入口。Open methods of OIDC. */
$config->openMethods[] = 'oidc.authorize';
$config->openMethods[] = 'oidc.callback';
$config->openMethods[] = 'oidc.me';
