<?php
/**
 * 服务清单 GitHub 同步的 model 扩展方法（由框架合并进 programModel）。
 * Model extension methods of syncing programs from GitHub, merged into programModel by the framework.
 */

/**
 * 获取 GitHub 仓库 .ai-flow/services 目录下所有 yaml 文件名（去扩展名）组成的集合。
 * Get service names from yaml files under .ai-flow/services of the GitHub repo.
 *
 * @param  string $error  失败时写出的错误信息。
 * @access public
 * @return array|false  服务名数组；请求失败返回 false 并写出 $error。
 */
public function getGitHubServiceNames(&$error = '')
{
    $config = $this->config->program->github;
    $url    = rtrim((string)$config->api, '/') . '/repos/' . $config->repo . '/contents/' . $config->path . '?ref=' . urlencode($config->branch);

    $token = trim((string)$config->token);
    if($token === '')
    {
        /* 复用 prodissue 模块已配置的 Token（线上由密钥文件注入）。Reuse the token configured in prodissue module. */
        $this->app->loadConfig('prodissue');
        if(isset($this->config->prodissue->github->token)) $token = trim((string)$this->config->prodissue->github->token);
    }

    $headers = array('Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: ZenTao-PMS');
    if($token !== '') $headers[] = 'Authorization: Bearer ' . $token;

    $result = commonModel::http($url, null, array(), $headers, 'data', 'GET', 60, true);
    $body   = isset($result['body']) ? $result['body'] : (isset($result[0]) ? $result[0] : '');
    $code   = isset($result[1]) ? (int)$result[1] : 0;

    $decoded = json_decode($body);
    if($code != 200 || !is_array($decoded))
    {
        $error = (is_object($decoded) && !empty($decoded->message)) ? $decoded->message : ('HTTP ' . $code);
        return false;
    }

    $names = array();
    foreach($decoded as $item)
    {
        if(empty($item->type) || $item->type != 'file') continue;
        if(!preg_match('/\.(yaml|yml)$/i', $item->name)) continue;
        if(strtolower($item->name) === '_template.yaml') continue;   /* 示例模板文件，不纳入服务清单。 */

        $name = preg_replace('/\.(yaml|yml)$/i', '', $item->name);
        if($name === '') continue;
        $names[$name] = $name;
    }

    sort($names);
    return $names;
}

/**
 * 同步 GitHub 服务清单：已存在（未删除）的服务清单跳过，缺失的按计划日期=长期创建。
 * Sync programs from GitHub. Existing programs are skipped; missing ones are created with long-term schedule.
 *
 * @access public
 * @return array  array('success'=>bool, 'message'=>string, 'created'=>int, 'skipped'=>int)。
 */
public function syncGitHubServices()
{
    $error = '';
    $names = $this->getGitHubServiceNames($error);
    if($names === false) return array('success' => false, 'message' => $error, 'created' => 0, 'skipped' => 0, 'names' => array());

    /* 现有的服务清单名称集合（含父子层级下所有未删除的 program），用于跳过重复。 */
    $existing = $this->dao->select('name')->from(TABLE_PROGRAM)
        ->where('type')->eq('program')
        ->andWhere('deleted')->eq('0')
        ->fetchPairs('name', 'name');

    $now     = helper::now();
    $today   = helper::today();
    $account = (isset($this->app->user) && !empty($this->app->user->account)) ? $this->app->user->account : 'system';

    $created = 0;
    $skipped = 0;
    $createdNames = array();   /* 本次新增的服务清单名称，供弹窗展示。 */
    foreach($names as $name)
    {
        if(isset($existing[$name]))
        {
            $skipped++;
            continue;
        }

        $program = new stdclass();
        $program->name           = $name;
        $program->code           = '';
        $program->type           = 'program';
        $program->parent         = 0;
        $program->status         = 'doing';
        $program->begin          = $today;
        $program->end            = LONG_TIME;   /* 计划日期：长期。 */
        $program->acl            = 'open';
        $program->openedBy       = $account;
        $program->openedDate     = $now;
        $program->lastEditedBy   = $account;
        $program->lastEditedDate = $now;

        $this->dao->insert(TABLE_PROGRAM)->data($program)->exec();
        if(dao::isError())
        {
            return array('success' => false, 'message' => dao::getError(), 'created' => $created, 'skipped' => $skipped, 'names' => $createdNames);
        }

        $programID = $this->dao->lastInsertId();
        $this->dao->update(TABLE_PROGRAM)->set('`order`')->eq($programID * 5)->where('id')->eq($programID)->exec();
        $this->setTreePath($programID);

        $created++;
        $createdNames[] = $name;
    }

    return array('success' => true, 'message' => '', 'created' => $created, 'skipped' => $skipped, 'names' => $createdNames);
}
