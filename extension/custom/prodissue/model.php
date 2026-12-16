<?php
/**
 * 现网问题模块模型。
 * Model of prodissue module.
 */
class prodissueModel extends model
{
    /**
     * 获取现网问题列表。
     * Get production issue list.
     *
     * @param  int    $projectID
     * @param  string $status
     * @param  string $keyword
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($projectID = 0, $status = 'all', $keyword = '', $orderBy = 'id_desc', $pager = null)
    {
        $issues = $this->dao->select('*')->from(TABLE_PROD_ISSUE)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
            ->beginIF($keyword !== '')->andWhere('title')->like('%' . $keyword . '%')->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll();

        return $this->processIssues($issues);
    }

    /**
     * 统计现网问题数量。
     * Count production issues.
     *
     * @param  int    $projectID
     * @param  string $status
     * @param  string $keyword
     * @access public
     * @return int
     */
    public function getCount($projectID = 0, $status = 'all', $keyword = '')
    {
        return (int)$this->dao->select('COUNT(1) AS count')->from(TABLE_PROD_ISSUE)
            ->where('deleted')->eq('0')
            ->beginIF($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
            ->beginIF($keyword !== '')->andWhere('title')->like('%' . $keyword . '%')->fi()
            ->fetch('count');
    }

    /**
     * 通过 ID 获取现网问题。
     * Get a production issue by id.
     *
     * @param  int $issueID
     * @access public
     * @return object|false
     */
    public function getByID($issueID)
    {
        $issue = $this->dao->select('*')->from(TABLE_PROD_ISSUE)
            ->where('id')->eq((int)$issueID)
            ->andWhere('deleted')->eq('0')
            ->fetch();

        if(!$issue) return false;

        $issues = $this->processIssues(array($issue));
        return reset($issues);
    }

    /**
     * 补充项目名称、人员姓名。
     * Append project and user names.
     *
     * @param  array $issues
     * @access public
     * @return array
     */
    public function processIssues($issues)
    {
        if(empty($issues)) return array();

        $projects = $this->loadModel('project')->getPairs(false, '');
        $users    = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');

        foreach($issues as $issue)
        {
            $issue->projectName   = isset($projects[$issue->project]) ? $projects[$issue->project] : '';
            $issue->foundByName   = isset($users[$issue->foundBy]) ? $users[$issue->foundBy] : $issue->foundBy;
            $issue->ownerName     = isset($users[$issue->owner]) ? $users[$issue->owner] : $issue->owner;
            $issue->createdByName = isset($users[$issue->createdBy]) ? $users[$issue->createdBy] : $issue->createdBy;
        }

        return $issues;
    }

    /**
     * 创建现网问题。
     * Create a production issue.
     *
     * @param  object $data
     * @access public
     * @return int|false
     */
    public function create($data)
    {
        $this->dao->insert(TABLE_PROD_ISSUE)->data($data)
            ->autoCheck()
            ->batchCheck('project,title', 'notempty')
            ->exec();

        if(dao::isError()) return false;

        $issueID = $this->dao->lastInsertID();
        $this->loadModel('file')->saveUpload('prodissue', $issueID);

        return $issueID;
    }

    /**
     * 更新现网问题。
     * Update a production issue.
     *
     * @param  int    $issueID
     * @param  object $data
     * @access public
     * @return bool
     */
    public function update($issueID, $data)
    {
        $this->dao->update(TABLE_PROD_ISSUE)->data($data)
            ->autoCheck()
            ->batchCheck('project,title', 'notempty')
            ->where('id')->eq((int)$issueID)
            ->exec();

        if(dao::isError()) return false;

        $this->loadModel('file')->saveUpload('prodissue', (int)$issueID);

        return true;
    }

    /**
     * 删除现网问题（逻辑删除）。
     * Delete a production issue.
     *
     * @param  int $issueID
     * @access public
     * @return bool
     */
    public function deleteIssue($issueID)
    {
        $this->dao->update(TABLE_PROD_ISSUE)->set('deleted')->eq('1')->where('id')->eq((int)$issueID)->exec();
        return !dao::isError();
    }
}
