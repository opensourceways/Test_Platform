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
}
