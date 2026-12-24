<?php
/**
 * 开源社区模块控制器。
 * Control of community module.
 */
class community extends control
{
    /**
     * 使用旧版页面渲染，并固定当前应用为 community。
     * Render legacy pages and keep community as the current app.
     *
     * @param  string $moduleName
     * @param  string $methodName
     * @access public
     * @return void
     */
    public function display($moduleName = '', $methodName = '')
    {
        $this->app->tab = 'community';
        helper::setcookie('tab', 'community');

        $_GET['zin'] = '0';
        parent::display($moduleName, $methodName);
    }

    /**
     * 默认进入列表页。
     * Index page.
     *
     * @access public
     * @return void
     */
    public function index()
    {
        $this->locate($this->createLink('community', 'browse'));
    }

    /**
     * 开源社区列表。
     * Browse community records.
     *
     * @param  string $keyword
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($keyword = '', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $keyword = trim((string)$keyword);

        $this->app->loadClass('pager', true);
        $recTotal = $this->community->getCount($keyword);
        $pager    = new pager($recTotal, $recPerPage, $pageID);

        $this->view->title   = $this->lang->community->common;
        $this->view->items   = $this->community->getList($keyword, $orderBy, $pager);
        $this->view->keyword = $keyword;
        $this->view->orderBy = $orderBy;
        $this->view->pager   = $pager;

        $this->display();
    }

    /**
     * 新增开源社区。
     * Create a community record.
     *
     * @access public
     * @return void
     */
    public function create()
    {
        if($_POST)
        {
            $data = $this->buildData();
            $data->createdBy   = $this->app->user->account;
            $data->createdDate = helper::now();

            $communityID = $this->community->create($data);
            if(!$communityID) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('community', $communityID, 'opened');

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('community', 'browse')));
        }

        $this->view->title  = $this->lang->community->common . $this->lang->hyphen . $this->lang->community->create;
        $this->view->groups = $this->community->getProjectGroups();
        $this->display();
    }

    /**
     * 编辑开源社区。
     * Edit a community record.
     *
     * @param  int $communityID
     * @access public
     * @return void
     */
    public function edit($communityID)
    {
        $community = $this->community->getByID($communityID);
        if(!$community) return $this->send(array('result' => 'fail', 'message' => $this->lang->community->notFound));

        if($_POST)
        {
            $data = $this->buildData();
            $data->editedBy   = $this->app->user->account;
            $data->editedDate = helper::now();

            if(!$this->community->update($communityID, $data)) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('community', $communityID, 'edited');

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('community', 'browse')));
        }

        $this->view->title           = $this->lang->community->common . $this->lang->hyphen . $this->lang->community->edit;
        $this->view->community       = $community;
        $this->view->groups          = $this->community->getProjectGroups();
        $this->view->checkedProjects = array_keys($community->projects);
        $this->display();
    }

    /**
     * 开源社区详情。
     * View a community record.
     *
     * @param  int $communityID
     * @access public
     * @return void
     */
    public function view($communityID)
    {
        $community = $this->community->getByID($communityID);
        if(!$community) return $this->send(array('result' => 'fail', 'message' => $this->lang->community->notFound));

        $this->view->title     = $this->lang->community->common . $this->lang->hyphen . $community->name;
        $this->view->community = $community;
        $this->display();
    }

    /**
     * 删除开源社区。
     * Delete a community record.
     *
     * @param  int    $communityID
     * @param  string $confirm
     * @access public
     * @return void
     */
    public function delete($communityID, $confirm = 'no')
    {
        if($confirm != 'yes') return print(js::confirm($this->lang->community->confirmDelete, $this->createLink('community', 'delete', "communityID=$communityID&confirm=yes")));

        $this->community->deleteCommunity($communityID);
        $this->loadModel('action')->create('community', $communityID, 'deleted');

        return $this->send(array('result' => 'success', 'message' => $this->lang->community->deleted, 'locate' => $this->createLink('community', 'browse')));
    }

    /**
     * 按项目仓库拉取关联的开源社区 pairs，供 Bug 表单联动刷新。
     * Get community pairs of a project for the bug form linkage.
     *
     * @param  int $projectID
     * @access public
     * @return void
     */
    public function ajaxGetByProject($projectID = 0)
    {
        return print(json_encode($this->community->getPairsByProject((int)$projectID)));
    }

    /**
     * 组装表单数据。
     * Build data from post.
     *
     * @access private
     * @return object
     */
    private function buildData()
    {
        $data = new stdclass();
        $data->name     = trim((string)$this->post->name);
        $data->desc     = trim((string)$this->post->desc);
        $data->projects = $this->post->projects ? array_map('intval', (array)$this->post->projects) : array();

        return $data;
    }
}
