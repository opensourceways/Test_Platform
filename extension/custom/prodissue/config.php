<?php
/**
 * 现网问题模块配置。
 * Config of prodissue module.
 */
if(!defined('TABLE_PROD_ISSUE')) define('TABLE_PROD_ISSUE', '`' . $config->db->prefix . 'prodissue`');

$config->prodissue = new stdclass();
$config->prodissue->editor = new stdclass();
$config->prodissue->editor->create = array('id' => 'rootCause,solution,prevention', 'tools' => 'simple');
$config->prodissue->editor->edit   = array('id' => 'rootCause,solution,prevention', 'tools' => 'simple');

/* 持续时间达到该天数后向负责人发送提醒邮件。 */
$config->prodissue->remindDays = 3;

/* 从 GitHub 同步带指定标签的 issue 到现网问题。 */
$config->prodissue->github = new stdclass();
$config->prodissue->github->api           = 'https://api.github.com';  // GitHub API 地址，GitHub Enterprise 可改为 https://域名/api/v3。
$config->prodissue->github->token         = getenv('PRODISSUE_GITHUB_TOKEN') ?: ''; // GitHub Token 从环境变量读取，读取 GitHub Projects 状态时必须配置。

/* 环境变量未配置时，从 Vault Agent 挂载的密钥文件读取，避免把 token 写入仓库。 */
$prodissueGithubTokenFile = (string)getenv('PRODISSUE_GITHUB_TOKEN_FILE');
if($prodissueGithubTokenFile === '')
{
    /* 依次尝试项目内的 vault 目录（本地调试）与容器挂载点（线上 Vault Agent）。 */
    foreach(array(dirname(__DIR__, 3) . '/vault/secrets/config', '/vault/secrets/config') as $prodissueGithubTokenCandidate)
    {
        if(is_file($prodissueGithubTokenCandidate)) { $prodissueGithubTokenFile = $prodissueGithubTokenCandidate; break; }
    }
}
if($config->prodissue->github->token === '' && $prodissueGithubTokenFile !== '' && is_readable($prodissueGithubTokenFile))
{
    $prodissueGithubSecret = trim((string)file_get_contents($prodissueGithubTokenFile));
    $prodissueGithubToken  = '';

    if($prodissueGithubSecret !== '')
    {
        if($prodissueGithubSecret[0] === '{')
        {
            $prodissueGithubJson = json_decode($prodissueGithubSecret, true);
            if(is_array($prodissueGithubJson))
            {
                $prodissueGithubSources = array($prodissueGithubJson);
                if(!empty($prodissueGithubJson['data']) && is_array($prodissueGithubJson['data'])) $prodissueGithubSources[] = $prodissueGithubJson['data'];
                if(!empty($prodissueGithubJson['data']['data']) && is_array($prodissueGithubJson['data']['data'])) $prodissueGithubSources[] = $prodissueGithubJson['data']['data'];

                foreach($prodissueGithubSources as $prodissueGithubSource)
                {
                    foreach(array('GXZ_GITHUB_TOKEN', 'gxz_github_token', 'PRODISSUE_GITHUB_TOKEN', 'GITHUB_TOKEN', 'github_token', 'token') as $prodissueGithubKey)
                    {
                        if(!empty($prodissueGithubSource[$prodissueGithubKey]) && is_string($prodissueGithubSource[$prodissueGithubKey]))
                        {
                            $prodissueGithubToken = trim($prodissueGithubSource[$prodissueGithubKey]);
                            break 2;
                        }
                    }
                }
            }
        }
        else
        {
            foreach(explode("\n", str_replace("\r", '', $prodissueGithubSecret)) as $prodissueGithubLine)
            {
                $prodissueGithubLine = trim($prodissueGithubLine);
                if($prodissueGithubLine === '' || $prodissueGithubLine[0] === '#') continue;
                if(stripos($prodissueGithubLine, 'export ') === 0) $prodissueGithubLine = trim(substr($prodissueGithubLine, 7));
                if(!preg_match('/^[\'"]?([A-Za-z_][A-Za-z0-9_]*)[\'"]?\s*[:=]\s*(.*)$/', $prodissueGithubLine, $prodissueGithubMatches)) continue;

                $prodissueGithubKey   = strtoupper($prodissueGithubMatches[1]);
                $prodissueGithubValue = trim($prodissueGithubMatches[2]);
                if(strlen($prodissueGithubValue) >= 2 && (($prodissueGithubValue[0] === '"' && substr($prodissueGithubValue, -1) === '"') || ($prodissueGithubValue[0] === "'" && substr($prodissueGithubValue, -1) === "'"))) $prodissueGithubValue = substr($prodissueGithubValue, 1, -1);

                if(in_array($prodissueGithubKey, array('GXZ_GITHUB_TOKEN', 'PRODISSUE_GITHUB_TOKEN', 'GITHUB_TOKEN', 'TOKEN'), true)) $prodissueGithubToken = trim($prodissueGithubValue);
                if($prodissueGithubToken !== '') break;
            }

            if($prodissueGithubToken === '' && strpos($prodissueGithubSecret, "\n") === false && strpos($prodissueGithubSecret, '=') === false && strpos($prodissueGithubSecret, ':') === false) $prodissueGithubToken = $prodissueGithubSecret;
        }
    }

    if($prodissueGithubToken !== '') $config->prodissue->github->token = $prodissueGithubToken;
    unset($prodissueGithubSecret, $prodissueGithubToken, $prodissueGithubJson, $prodissueGithubSources, $prodissueGithubSource, $prodissueGithubKey, $prodissueGithubLine, $prodissueGithubMatches, $prodissueGithubValue, $prodissueGithubTokenCandidate);
}
$config->prodissue->github->label         = 'bug';                     // 只同步带该标签的 issue。
$config->prodissue->github->repos         = array('opensourceways/backlog');                   // 需要同步的仓库，支持 owner/repo 或仓库 issues 地址，如 array('opensourceways/backlog')。
$config->prodissue->github->projectID     = 44;                         // 回填的现网问题归属的禅道项目 ID。
$config->prodissue->github->projectOwner  = '';                        // GitHub Projects 的 owner（组织或用户），留空则按 issue 开关状态回填。
$config->prodissue->github->projectNumber = 0;                         // GitHub Projects 的编号。
$config->prodissue->github->statusField   = 'Status';                  // Projects 中表示状态的单选字段名称。
$config->prodissue->github->statusMap     = array('todo' => 'open', 'inprogress' => 'fixing', 'inreview' => 'fixing', 'done' => 'resolved');
$config->prodissue->github->userMap       = array();                   // GitHub 账号 => 禅道账号，未配置时按同名匹配。
$config->prodissue->github->importer      = 'system';                  // 同步数据的创建人/修改人。
$config->prodissue->github->cron          = '0 0 * * *';               // 同步定时规则（5 段 cron 表达式），默认每天 0 点。
