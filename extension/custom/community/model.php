<?php
/**
 * 开源社区模块模型。
 * Model of community module.
 */
class communityModel extends model
{
    /**
     * 获取开源社区列表。
     * Get community list.
     *
     * @param  string $keyword
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($keyword = '', $orderBy = 'id_desc', $pager = null)
    {
        $items = $this->dao->select('*')->from(TABLE_COMMUNITY)
            ->where('deleted')->eq('0')
            ->beginIF($keyword !== '')->andWhere('name')->like('%' . $keyword . '%')->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll();

        return $this->processItems($items);
    }

    /**
     * 统计开源社区数量。
     * Count community records.
     *
     * @param  string $keyword
     * @access public
     * @return int
     */
    public function getCount($keyword = '')
    {
        return (int)$this->dao->select('COUNT(1) AS count')->from(TABLE_COMMUNITY)
            ->where('deleted')->eq('0')
            ->beginIF($keyword !== '')->andWhere('name')->like('%' . $keyword . '%')->fi()
            ->fetch('count');
    }

    /**
     * 通过 ID 获取开源社区，附带关联的项目仓库。
     * Get a community record by id with linked projects.
     *
     * @param  int $communityID
     * @access public
     * @return object|false
     */
    public function getByID($communityID)
    {
        $community = $this->dao->select('*')->from(TABLE_COMMUNITY)
            ->where('id')->eq((int)$communityID)
            ->andWhere('deleted')->eq('0')
            ->fetch();

        if(!$community) return false;

        $items = $this->processItems(array($community));
        return reset($items);
    }

    /**
     * 补充关联项目仓库与人员姓名。
     * Append linked projects and user names.
     *
     * @param  array $items
     * @access public
     * @return array
     */
    public function processItems($items)
    {
        if(empty($items)) return array();

        $communityIDs = array();
        foreach($items as $item) $communityIDs[] = (int)$item->id;

        /* 批量取关联关系，避免逐条查询。 Batch fetch relations to avoid N+1 queries. */
        $relations = $this->dao->select('community, project')->from(TABLE_COMMUNITYPROJECT)
            ->where('community')->in($communityIDs)
            ->fetchAll();
        $relationMap = array();
        foreach($relations as $relation) $relationMap[(int)$relation->community][] = (int)$relation->project;

        $programs = $this->getProgramPairs();
        $projects = $this->getProjectPairs();
        $users    = $this->loadModel('user')->getPairs('noempty|nodeleted|noletter');

        foreach($items as $item)
        {
            $item->projects = array();
            $linkedProjects = isset($relationMap[(int)$item->id]) ? $relationMap[(int)$item->id] : array();
            foreach($linkedProjects as $projectID)
            {
                if(!isset($projects[$projectID])) continue;

                $project = $projects[$projectID];
                $item->projects[$projectID] = (object)array(
                    'id'          => $projectID,
                    'name'        => $project->name,
                    'programID'   => (int)$project->parent,
                    'programName' => isset($programs[$project->parent]) ? $programs[$project->parent] : '',
                );
            }

            $item->createdByName = isset($users[$item->createdBy]) ? $users[$item->createdBy] : $item->createdBy;
            $item->editedByName  = !empty($item->editedBy) && isset($users[$item->editedBy]) ? $users[$item->editedBy] : $item->editedBy;
        }

        return $items;
    }

    /**
     * 创建开源社区。
     * Create a community record.
     *
     * @param  object $data
     * @access public
     * @return int|false
     */
    public function create($data)
    {
        $projects = isset($data->projects) ? (array)$data->projects : array();
        unset($data->projects);

        $this->dao->insert(TABLE_COMMUNITY)->data($data)
            ->autoCheck()
            ->batchCheck('name', 'notempty')
            ->exec();

        if(dao::isError()) return false;

        $communityID = $this->dao->lastInsertID();
        $this->saveProjects($communityID, $projects);

        return $communityID;
    }

    /**
     * 更新开源社区。
     * Update a community record.
     *
     * @param  int    $communityID
     * @param  object $data
     * @access public
     * @return bool
     */
    public function update($communityID, $data)
    {
        $projects = isset($data->projects) ? (array)$data->projects : array();
        unset($data->projects);

        $this->dao->update(TABLE_COMMUNITY)->data($data)
            ->autoCheck()
            ->batchCheck('name', 'notempty')
            ->where('id')->eq((int)$communityID)
            ->exec();

        if(dao::isError()) return false;

        $this->saveProjects($communityID, $projects);

        return true;
    }

    /**
     * 删除开源社区（逻辑删除）。命名规避父类 model::delete 的签名冲突。
     * Soft delete a community record. Named to avoid the PHP8 signature conflict with model::delete.
     *
     * @param  int $communityID
     * @access public
     * @return bool
     */
    public function deleteCommunity($communityID)
    {
        $this->dao->update(TABLE_COMMUNITY)->set('deleted')->eq('1')->where('id')->eq((int)$communityID)->exec();

        if(dao::isError()) return false;

        return true;
    }

    /**
     * 获取指定项目仓库关联的开源社区 pairs，供 Bug 表单联动使用。
     * Get community pairs linked to a project for the bug form picker.
     *
     * @param  int $projectID
     * @access public
     * @return array
     */
    public function getPairsByProject($projectID)
    {
        $projectID = (int)$projectID;
        if(!$projectID) return array();

        $communityIDs = $this->dao->select('community')->from(TABLE_COMMUNITYPROJECT)
            ->where('project')->eq($projectID)
            ->fetchAll('community');
        if(empty($communityIDs)) return array();

        /* in() 必须传数组。 in() only accepts an array. */
        return $this->dao->select('id, name')->from(TABLE_COMMUNITY)
            ->where('id')->in(array_keys($communityIDs))
            ->andWhere('deleted')->eq('0')
            ->orderBy('id_asc')
            ->fetchPairs();
    }

    /**
     * 获取开源社区已关联的项目仓库 ID 列表。
     * Get linked project ids of a community.
     *
     * @param  int $communityID
     * @access public
     * @return array
     */
    public function getProjects($communityID)
    {
        $rows = $this->dao->select('project')->from(TABLE_COMMUNITYPROJECT)
            ->where('community')->eq((int)$communityID)
            ->fetchAll('project');

        return array_map('intval', array_keys($rows));
    }

    /**
     * 重建开源社区与项目仓库的关联关系。
     * Rebuild relations between a community and projects.
     *
     * @param  int   $communityID
     * @param  array $projectIDs
     * @access public
     * @return void
     */
    public function saveProjects($communityID, $projectIDs)
    {
        $communityID = (int)$communityID;

        $this->dao->delete()->from(TABLE_COMMUNITYPROJECT)->where('community')->eq($communityID)->exec();

        $projectIDs = array_unique(array_map('intval', $projectIDs));
        if(empty($projectIDs)) return;

        foreach($projectIDs as $projectID)
        {
            if(!$projectID) continue;
            $this->dao->insert(TABLE_COMMUNITYPROJECT)
                ->set('community')->eq($communityID)
                ->set('project')->eq($projectID)
                ->exec();
        }
    }

    /**
     * 按所属服务清单分组的项目仓库列表，供多选勾选使用。
     * Project list grouped by parent program for the checkbox group.
     *
     * @access public
     * @return array
     */
    public function getProjectGroups()
    {
        $programs = $this->getProgramPairs();
        $projects = $this->getProjectPairs();

        $groups = array();
        foreach($projects as $projectID => $project)
        {
            $programID   = (int)$project->parent;
            $programName = isset($programs[$programID]) ? $programs[$programID] : '';
            $groupKey    = $programName !== '' ? $programID : 0;

            if(!isset($groups[$groupKey]))
            {
                $groups[$groupKey] = (object)array(
                    'programID'   => $programID,
                    'programName' => $programName !== '' ? $programName : $this->lang->community->noProgram,
                    'projects'    => array(),
                );
            }
            $groups[$groupKey]->projects[$projectID] = $project->name;
        }

        /* 服务清单排序稳定：有归属的按服务清单 ID 排，未关联的排最后。 */
        ksort($groups);

        return $groups;
    }

    /**
     * 获取服务清单（zt_project type='program'）pairs。
     * Get program pairs.
     *
     * @access private
     * @return array
     */
    private function getProgramPairs()
    {
        return $this->dao->select('id, name')->from(TABLE_PROJECT)
            ->where('type')->eq('program')
            ->andWhere('deleted')->eq('0')
            ->fetchPairs();
    }

    /**
     * 获取项目仓库（zt_project type='project'）id => 对象 pairs。
     * Get project pairs with parent info.
     *
     * @access private
     * @return array
     */
    private function getProjectPairs()
    {
        return $this->dao->select('id, name, parent')->from(TABLE_PROJECT)
            ->where('type')->eq('project')
            ->andWhere('deleted')->eq('0')
            ->orderBy('id_asc')
            ->fetchAll('id');
    }
}
