<?php
/**
 * 需求提测模块模型。
 * Model of reqtest module.
 */
class reqtestModel extends model
{
    /**
     * 写入需求提测模块日志，便于排查问题。
     * Write a log line of the reqtest module.
     *
     * @param  string $action  操作名称
     * @param  string $message 日志说明
     * @param  mixed  $data    附加数据
     * @access public
     * @return void
     */
    public function log($action, $message = '', $data = array())
    {
        $logRoot = $this->app->getLogRoot();
        if(empty($logRoot)) return;

        $runMode = PHP_SAPI == 'cli' ? '_cli' : '';
        $logFile = $logRoot . 'reqtest' . $runMode . '.' . date('Ymd') . '.log.php';
        if(!is_file($logFile)) @file_put_contents($logFile, "<?php\n die();\n?" . ">\n");
        if(!is_writable($logFile)) return;

        $account = isset($this->app->user->account) ? $this->app->user->account : 'guest';
        $ip      = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $uri     = $this->app->getURI();

        $line  = date('Ymd H:i:s') . " [reqtest][{$action}] account={$account} ip={$ip} uri={$uri}";
        if($message !== '') $line .= " message={$message}";
        if(!empty($data))   $line .= ' data=' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $line .= PHP_EOL;

        @file_put_contents($logFile, $line, FILE_APPEND);
    }

    /**
     * 获取需求提测列表。
     * Get requirement test list.
     *
     * @param  int    $projectID
     * @param  string $keyword
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($projectID = 0, $keyword = '', $orderBy = 'id_desc', $pager = null)
    {
        $items = $this->dao->select('*')->from(TABLE_REQTEST)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIF($keyword !== '')->andWhere('title')->like('%' . $keyword . '%')->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll();

        $this->log('query.getList', 'fetch requirement test list', array(
            'projectID' => $projectID,
            'keyword'   => $keyword,
            'orderBy'   => $orderBy,
            'count'     => count($items),
            'sql'       => $this->dao->get(),
        ));

        return $this->processItems($items);
    }

    /**
     * 统计需求提测数量。
     * Count requirement test records.
     *
     * @param  int    $projectID
     * @param  string $keyword
     * @access public
     * @return int
     */
    public function getCount($projectID = 0, $keyword = '')
    {
        $count = (int)$this->dao->select('COUNT(1) AS count')->from(TABLE_REQTEST)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIF($keyword !== '')->andWhere('title')->like('%' . $keyword . '%')->fi()
            ->fetch('count');

        $this->log('query.getCount', 'count requirement test records', array(
            'projectID' => $projectID,
            'keyword'   => $keyword,
            'count'     => $count,
            'sql'       => $this->dao->get(),
        ));

        return $count;
    }

    /**
     * 通过 ID 获取需求提测记录。
     * Get a requirement test record by id.
     *
     * @param  int $itemID
     * @access public
     * @return object|false
     */
    public function getByID($itemID)
    {
        $item = $this->dao->select('*')->from(TABLE_REQTEST)
            ->where('id')->eq((int)$itemID)
            ->andWhere('deleted')->eq('0')
            ->fetch();

        if(!$item) return false;

        $items = $this->processItems(array($item));
        return reset($items);
    }

    /**
     * 补充项目名称、人员姓名。
     * Append project and user names.
     *
     * @param  array $items
     * @access public
     * @return array
     */
    public function processItems($items)
    {
        if(empty($items)) return array();

        $projects = $this->loadModel('project')->getPairs(false, '');
        $users    = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');

        foreach($items as $item)
        {
            $item->projectName   = isset($projects[$item->project]) ? $projects[$item->project] : '';
            $item->createdByName = isset($users[$item->createdBy]) ? $users[$item->createdBy] : $item->createdBy;
        }

        return $items;
    }

    /**
     * 创建需求提测记录。
     * Create a requirement test record.
     *
     * @param  object $data
     * @access public
     * @return int|false
     */
    public function create($data)
    {
        $this->dao->insert(TABLE_REQTEST)->data($data)
            ->autoCheck()
            ->batchCheck('title', 'notempty')
            ->exec();

        if(dao::isError())
        {
            $this->log('create.fail', 'create requirement test record failed', array(
                'data'  => $data,
                'sql'   => $this->dao->get(),
                'error' => dao::getError(),
            ));
            return false;
        }

        $itemID = $this->dao->lastInsertID();
        $this->log('create.success', 'create requirement test record success', array('itemID' => $itemID, 'data' => $data));

        return $itemID;
    }

    /**
     * 更新需求提测记录。
     * Update a requirement test record.
     *
     * @param  int    $itemID
     * @param  object $data
     * @access public
     * @return bool
     */
    public function update($itemID, $data)
    {
        $this->dao->update(TABLE_REQTEST)->data($data)
            ->autoCheck()
            ->batchCheck('title', 'notempty')
            ->where('id')->eq((int)$itemID)
            ->exec();

        if(dao::isError())
        {
            $this->log('edit.fail', 'update requirement test record failed', array(
                'itemID' => $itemID,
                'data'   => $data,
                'sql'    => $this->dao->get(),
                'error'  => dao::getError(),
            ));
            return false;
        }

        $this->log('edit.success', 'update requirement test record success', array('itemID' => $itemID, 'data' => $data));

        return true;
    }

    /**
     * 删除需求提测记录（逻辑删除）。
     * Delete a requirement test record.
     *
     * @param  int $itemID
     * @access public
     * @return bool
     */
    public function deleteItem($itemID)
    {
        $this->dao->update(TABLE_REQTEST)->set('deleted')->eq('1')->where('id')->eq((int)$itemID)->exec();

        if(dao::isError())
        {
            $this->log('delete.fail', 'delete requirement test record failed', array(
                'itemID' => $itemID,
                'sql'    => $this->dao->get(),
                'error'  => dao::getError(),
            ));
            return false;
        }

        $this->log('delete.success', 'delete requirement test record success', array('itemID' => $itemID));

        return true;
    }

    /**
     * 从 GitHub 获取带 need_itest 标签的全部 open issue（自动分页）。
     * Get all open issues with the need_itest label from GitHub.
     *
     * @param  string $error  失败时的错误信息
     * @access public
     * @return array|false
     */
    public function getGitHubNeedItestIssues(&$error = '')
    {
        $error  = '';
        $github = $this->config->reqtest->github;

        /* 禅道按模块惰性加载 config，reqtest 请求里 prodissue 配置默认未加载，需显式加载后再复用其 token。 */
        if(empty($this->config->prodissue->github->token)) $this->app->loadModuleConfig('prodissue');

        $token = '';
        if(!empty($github->token)) $token = $github->token;
        if($token === '' && !empty($this->config->prodissue->github->token)) $token = $this->config->prodissue->github->token;

        $headers = array('Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: ZenTao-PMS');
        if($token !== '') $headers[] = 'Authorization: Bearer ' . $token;

        $issues = array();
        $page   = 1;

        do
        {
            $url = sprintf('%s/repos/%s/issues?labels=%s&state=open&per_page=100&page=%d', rtrim($github->api, '/'), $github->repo, $github->label, $page);

            $response = commonModel::http($url, null, array(), $headers, 'data', 'GET', 60, true);
            $body     = isset($response['body']) ? $response['body'] : '';
            $data     = json_decode($body);

            if(!is_array($data))
            {
                $error = 'GitHub API 返回异常：' . (is_string($body) && $body !== '' ? mb_substr($body, 0, 200) : '无响应内容');
                $this->log('sync.github.fail', 'fetch need_itest issues failed', array('url' => $url, 'error' => $error));
                return false;
            }

            foreach($data as $item)
            {
                if(isset($item->pull_request)) continue; /* issues API 同时返回 PR，跳过。 */

                $issue = new stdclass();
                $issue->url       = isset($item->html_url)   ? $item->html_url   : '';
                $issue->title     = isset($item->title)      ? $item->title      : '';
                $issue->createdAt = isset($item->created_at) ? $item->created_at : '';
                $issues[] = $issue;
            }

            $page++;
        }
        while(count($data) == 100);

        return $issues;
    }

    /**
     * 同步 GitHub need_itest issue 到需求提测列表，issue 链接相同的已存在记录跳过。
     * Sync GitHub need_itest issues into the reqtest list, skip existing ones.
     *
     * @access public
     * @return array
     */
    public function syncGitHubIssues()
    {
        $error  = '';
        $issues = $this->getGitHubNeedItestIssues($error);
        if($issues === false) return array('success' => false, 'message' => $error, 'created' => 0, 'skipped' => 0, 'names' => array());

        $existing = $this->dao->select('issue')->from(TABLE_REQTEST)->where('deleted')->eq('0')->fetchPairs('issue', 'issue');

        $created = 0;
        $skipped = 0;
        $names   = array();
        $now     = helper::now();
        $account = $this->app->user->account;

        foreach($issues as $issue)
        {
            if($issue->url === '' || $issue->title === '') continue;
            if(isset($existing[$issue->url])) { $skipped++; continue; }

            $data = new stdclass();
            $data->project     = 0;
            $data->issue       = $issue->url;
            $data->title       = mb_substr($issue->title, 0, 255);
            $data->submitDate  = $issue->createdAt !== '' ? substr($issue->createdAt, 0, 10) : null;
            $data->finished    = '0';
            $data->finishDate  = null;
            $data->createdBy   = $account;
            $data->createdDate = $now;
            $data->editedBy    = '';
            $data->editedDate  = null;

            $this->dao->insert(TABLE_REQTEST)->data($data)->exec();
            if(dao::isError())
            {
                $error = dao::getError();
                $this->log('sync.insert.fail', 'insert synced issue failed', array('issue' => $issue->url, 'error' => $error));
                return array('success' => false, 'message' => is_string($error) ? $error : json_encode($error), 'created' => $created, 'skipped' => $skipped, 'names' => $names);
            }

            $itemID = $this->dao->lastInsertID();
            $this->loadModel('action')->create('reqtest', $itemID, 'opened');

            $created++;
            $names[] = $data->title;
        }

        $this->log('sync.success', 'sync need_itest issues success', array('created' => $created, 'skipped' => $skipped));

        return array('success' => true, 'message' => '', 'created' => $created, 'skipped' => $skipped, 'names' => $names);
    }
}
